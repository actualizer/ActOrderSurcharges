<?php declare(strict_types=1);

namespace Act\OrderSurcharges\Cart;

use Act\OrderSurcharges\Cart\LineItem\CodFeeLineItemFactory;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\CheckoutPermissions;
use Shopware\Core\Checkout\Cart\CartBehavior;
use Shopware\Core\Checkout\Cart\CartProcessorInterface;
use Shopware\Core\Checkout\Cart\LineItem\CartDataCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Checkout\Cart\Tax\PercentageTaxRuleBuilder;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRule;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Contracts\Translation\TranslatorInterface;

class CodFeeProcessor implements CartProcessorInterface
{
    private SystemConfigService $systemConfigService;
    private QuantityPriceCalculator $calculator;
    private TranslatorInterface $translator;

    public function __construct(
        SystemConfigService $systemConfigService,
        QuantityPriceCalculator $calculator,
        TranslatorInterface $translator
    ) {
        $this->systemConfigService = $systemConfigService;
        $this->calculator = $calculator;
        $this->translator = $translator;
    }

    public function process(CartDataCollection $data, Cart $original, Cart $toCalculate, SalesChannelContext $context, CartBehavior $behavior): void
    {
        // During an admin order edit the order is recalculated through this same
        // processor. Preserve the COD fee exactly as it was persisted with the order
        // instead of recomputing it from the current config, which would retroactively
        // add, change or drop the fee on an existing order. Storefront checkout never
        // sets this flag, so storefront behaviour is unaffected.
        // CheckoutPermissions exists from Shopware 6.7.2.0 on; older releases have no such flag.
        if (class_exists(CheckoutPermissions::class) && $behavior->hasPermission(CheckoutPermissions::SKIP_CART_PERSISTENCE)) {
            $persisted = $original->getLineItems()->get(CodFeeLineItemFactory::TYPE);
            if ($persisted !== null) {
                $toCalculate->getLineItems()->add($persisted);
            }
            return;
        }

        // Check if plugin is active
        $isActive = $this->isConfigFlagEnabled('ActOrderSurcharges.config.codFeeActive', $context);

        if (!$isActive) {
            $this->removeCodFee($toCalculate);
            return;
        }

        // Check if payment method is COD
        if (!$this->isCodPayment($context)) {
            $this->removeCodFee($toCalculate);
            return;
        }

        // Check if cart has regular items
        if (!$this->hasRegularItems($toCalculate)) {
            $this->removeCodFee($toCalculate);
            return;
        }

        // Add or update COD fee
        $this->addCodFee($toCalculate, $context);
    }

    private function isConfigFlagEnabled(string $key, SalesChannelContext $context): bool
    {
        // Robust against config values persisted as strings ("false"/"0"), which a
        // plain (bool) cast — and thus SystemConfigService::getBool — would read as
        // true. filter_var normalises bool, "true"/"false", "1"/"0" and null.
        return filter_var(
            $this->systemConfigService->get($key, $context->getSalesChannelId()),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    private function isCodPayment(SalesChannelContext $context): bool
    {
        $paymentMethod = $context->getPaymentMethod();

        // An explicitly selected payment method is authoritative.
        $codPaymentMethodId = $this->systemConfigService->get(
            'ActOrderSurcharges.config.codPaymentMethodId',
            $context->getSalesChannelId()
        );
        if (is_string($codPaymentMethodId) && $codPaymentMethodId !== '') {
            return $paymentMethod->getId() === $codPaymentMethodId;
        }

        // Fallback for shops without a selection: recognise COD by the payment name.
        // "cod" must be a whole word so names merely containing it do not match.
        $paymentName = strtolower($paymentMethod->getName() ?? '');

        return strpos($paymentName, 'nachnahme') !== false ||
               strpos($paymentName, 'cash on delivery') !== false ||
               preg_match('/\bcod\b/', $paymentName) === 1;
    }

    private function hasRegularItems(Cart $cart): bool
    {
        foreach ($cart->getLineItems() as $item) {
            if ($item->getType() === LineItem::PRODUCT_LINE_ITEM_TYPE) {
                return true;
            }
        }
        return false;
    }

    private function removeCodFee(Cart $cart): void
    {
        $cart->getLineItems()->remove(CodFeeLineItemFactory::TYPE);
    }

    private function addCodFee(Cart $cart, SalesChannelContext $context): void
    {
        // Get fee amount from config
        $feeAmount = (float) ($this->systemConfigService->get(
            'ActOrderSurcharges.config.codFeeAmount',
            $context->getSalesChannelId()
        ) ?? 0.0);

        if ($feeAmount <= 0) {
            $this->removeCodFee($cart);
            return;
        }

        // Check if COD fee already exists
        $lineItem = $cart->getLineItems()->get(CodFeeLineItemFactory::TYPE);

        if ($lineItem === null) {
            $lineItem = CodFeeLineItemFactory::create(CodFeeLineItemFactory::TYPE);
            $cart->getLineItems()->add($lineItem);
        }

        $lineItem->setLabel($this->translator->trans(CodFeeLineItemFactory::SNIPPET_KEY));

        // Create price definition
        $definition = new QuantityPriceDefinition(
            $feeAmount,
            $this->getTaxRules($cart, $context),
            1
        );

        // Calculate price
        $price = $this->calculator->calculate($definition, $context);
        $lineItem->setPrice($price);
    }

    private function getTaxRules(Cart $cart, SalesChannelContext $context): TaxRuleCollection
    {
        // Split by the share each tax rate has in the goods of the cart.
        $goods = $cart->getLineItems()->filterType(LineItem::PRODUCT_LINE_ITEM_TYPE)->getPrices()->sum();
        $rules = (new PercentageTaxRuleBuilder())->buildRules($goods);
        if ($rules->count() > 0) {
            return $rules;
        }

        return new TaxRuleCollection([new TaxRule($this->getTaxRate($cart, $context))]);
    }

    private function getTaxRate(Cart $cart, SalesChannelContext $context): float
    {
        // Try to get tax rate from product items
        foreach ($cart->getLineItems() as $item) {
            if ($item->getType() === LineItem::PRODUCT_LINE_ITEM_TYPE && $item->getPrice() !== null) {
                $taxRules = $item->getPrice()->getTaxRules();
                $firstTaxRule = $taxRules->first();
                if ($firstTaxRule !== null) {
                    return $firstTaxRule->getTaxRate();
                }
            }
        }

        // Fallback to default tax rate
        return (float) ($this->systemConfigService->get(
            'ActOrderSurcharges.config.defaultTaxRate',
            $context->getSalesChannelId()
        ) ?? 19.0);
    }
}