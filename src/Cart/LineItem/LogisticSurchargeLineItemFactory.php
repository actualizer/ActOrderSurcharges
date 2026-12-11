<?php declare(strict_types=1);

namespace Act\OrderSurcharges\Cart\LineItem;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Framework\Struct\ArrayStruct;

final class LogisticSurchargeLineItemFactory
{
    public const TYPE = 'logistic-surcharge';
    public const SNIPPET_KEY = 'actualize.order.surcharges.logistic-surcharge';
    public const SNIPPET_KEY_PERCENTAGE = 'actualize.order.surcharges.logistic-surcharge-percentage';

    public static function create(string $id, int $quantity = 1): LineItem
    {
        $lineItem = new LineItem($id, self::TYPE, null, $quantity);
        $lineItem->setGood(false);
        $lineItem->setStackable(false);
        $lineItem->setRemovable(false);

        $lineItem->setPayloadValue('customFields', [
            'icon' => 'icon-shipping-box',
            'iconLabel' => 'actualize.order.surcharges.logistic-surcharge-icon-label',
            'isLogisticSurcharge' => true,
        ]);
        $lineItem->setPayloadValue('isLogisticSurcharge', true);
        $lineItem->setPayloadValue('hideDeliveryTime', true);

        $lineItem->addExtension('logisticSurcharge', new ArrayStruct());
        $lineItem->addExtension('cssClass', new ArrayStruct(['value' => 'cart-item-logistic-surcharge']));

        return $lineItem;
    }
}
