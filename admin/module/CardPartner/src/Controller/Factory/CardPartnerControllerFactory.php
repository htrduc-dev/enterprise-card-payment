<?php

namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Controller\CardPartnerController;
use CardPartner\Model\CardPartnerPaymentTable;
use CardPartner\Model\CardPartnerContractTable;

class CardPartnerControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerTable           = $container->get(CardPartnerTable::class);
        $cardPartnerPaymentTable    = $container->get(CardPartnerPaymentTable::class);
        $cpContractTable            = $container->get(CardPartnerContractTable::class);
        
        return new CardPartnerController($cardPartnerTable, $cardPartnerPaymentTable, $cpContractTable);
    }
}