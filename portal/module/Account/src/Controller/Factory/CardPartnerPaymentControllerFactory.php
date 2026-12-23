<?php

namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Account\Model\CardPartnerPaymentTable;
use Account\Controller\CardPartnerPaymentController;

class CardPartnerPaymentControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerPaymentTable = $container->get(CardPartnerPaymentTable::class);
        return new CardPartnerPaymentController($cardPartnerPaymentTable);
    }
}
