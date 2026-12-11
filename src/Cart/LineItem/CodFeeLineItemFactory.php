<?php declare(strict_types=1);

namespace Act\OrderSurcharges\Cart\LineItem;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Framework\Struct\ArrayStruct;

final class CodFeeLineItemFactory
{
    public const TYPE = 'cod-fee';
    public const SNIPPET_KEY = 'actualize.order.surcharges.cod-fee';

    public static function create(string $id, int $quantity = 1): LineItem
    {
        $lineItem = new LineItem($id, self::TYPE, null, $quantity);
        $lineItem->setGood(false);
        $lineItem->setStackable(false);
        $lineItem->setRemovable(false);

        $lineItem->setPayloadValue('customFields', [
            'icon' => 'icon-money',
            'iconLabel' => 'actualize.order.surcharges.cod-fee-icon-label',
            'isCodFee' => true,
        ]);
        $lineItem->setPayloadValue('isCodFee', true);
        $lineItem->setPayloadValue('hideDeliveryTime', true);

        $lineItem->addExtension('codFee', new ArrayStruct());
        $lineItem->addExtension('cssClass', new ArrayStruct(['value' => 'cart-item-cod-fee']));

        return $lineItem;
    }
}
