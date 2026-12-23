<?php

namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerPaymentTable;
use CardPartner\Model\CardPartnerTable;

use CardPartner\Controller\CardPartnerPaymentController;

class CardPartnerPaymentControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $CardPartnerPaymentTable = $container->get(CardPartnerPaymentTable::class);
        $cardPartnerTable = $container->get(CardPartnerTable::class);

        return new CardPartnerPaymentController($CardPartnerPaymentTable, $cardPartnerTable);
    }
}
