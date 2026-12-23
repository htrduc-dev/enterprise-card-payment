<?php

namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Account\Model\CardPartnerTable;
use Account\Model\CardPartnerPaymentTable;
use Base\Model\CardPartnerFileTable;
use Base\Model\CardPartnerContractTable;

use Account\Controller\CardPartnerController;
use Base\Model\DiscountTable;

class CardPartnerControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig              = $container->get('config');
        $cardPartnerTable           = $container->get(CardPartnerTable::class);
        $cardPartnerPaymentTable    = $container->get(CardPartnerPaymentTable::class);
        $cardPartnerFileTable       = $container->get(CardPartnerFileTable::class);
        $cardPartnerContractTable   = $container->get(CardPartnerContractTable::class);
        $discountTable              = $container->get(DiscountTable::class);

        return new CardPartnerController($aGlobalConfig, $cardPartnerTable, $cardPartnerPaymentTable, $cardPartnerFileTable, $cardPartnerContractTable, $discountTable);
    }
}
