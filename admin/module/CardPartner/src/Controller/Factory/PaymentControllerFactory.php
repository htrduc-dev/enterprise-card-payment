<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerPaymentTable;
use CardPartner\Controller\PaymentController;
use CardPartner\Model\CardPartnerStatementTable;

class PaymentControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpTable            = $container->get(CardPartnerTable::class);
        $cpPaymentTable     = $container->get(CardPartnerPaymentTable::class);
        $cpStatementTable   = $container->get(CardPartnerStatementTable::class);
        
        return new PaymentController($cpTable, $cpPaymentTable, $cpStatementTable);
    }
}

