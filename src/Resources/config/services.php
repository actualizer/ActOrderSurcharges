<?php declare(strict_types=1);

use Act\OrderSurcharges\Cart\CodFeeProcessor;
use Act\OrderSurcharges\Cart\LogisticSurchargeProcessor;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(LogisticSurchargeProcessor::class)
        ->args([
            service(SystemConfigService::class),
            service(QuantityPriceCalculator::class),
            service('translator'),
        ])
        ->tag('shopware.cart.processor', ['priority' => -5000]);

    $services->set(CodFeeProcessor::class)
        ->args([
            service(SystemConfigService::class),
            service(QuantityPriceCalculator::class),
            service('translator'),
        ])
        ->tag('shopware.cart.processor', ['priority' => -5100]);
};
