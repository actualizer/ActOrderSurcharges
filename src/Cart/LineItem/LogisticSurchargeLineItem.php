<?php declare(strict_types=1);

namespace Act\OrderSurcharges\Cart\LineItem;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Framework\Struct\ArrayStruct;

/**
 * @deprecated Not used by the plugin any more, use LogisticSurchargeLineItemFactory. Carts persisted by earlier plugin versions
 * contain serialized instances of this class and must still unserialize. Remove with the Shopware 6.8 release.
 */
// @phpstan-ignore class.extendsFinalByPhpDoc (kept only so previously persisted carts still unserialize)
class LogisticSurchargeLineItem extends LineItem
{
    public const TYPE = 'logistic-surcharge';
    public const SNIPPET_KEY = 'actualize.order.surcharges.logistic-surcharge';
    public const SNIPPET_KEY_PERCENTAGE = 'actualize.order.surcharges.logistic-surcharge-percentage';

    public function __construct(string $id, int $quantity = 1)
    {
        parent::__construct($id, self::TYPE, null, $quantity);
        $this->setGood(false);
        $this->setStackable(false);
        $this->setRemovable(false);
        
        // Add custom fields
        $this->setPayloadValue('customFields', [
            'icon' => 'icon-shipping-box',
            'iconLabel' => 'actualize.order.surcharges.logistic-surcharge-icon-label',
            'isLogisticSurcharge' => true
        ]);
        
        $this->setPayloadValue('isLogisticSurcharge', true);
        $this->setPayloadValue('hideDeliveryTime', true);
        
        // Add extensions
        $this->addExtension('logisticSurcharge', new ArrayStruct());
        $this->addExtension('cssClass', new ArrayStruct(['value' => 'cart-item-logistic-surcharge']));
    }
}