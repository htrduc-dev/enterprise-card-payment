<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerStatementTable;
use CardPartner\Controller\StatementController;
use Card\Model\CardPayTransTable;

class StatementControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerTable   = $container->get(CardPartnerTable::class);
        $cpStatementTable   = $container->get(CardPartnerStatementTable::class);
        $cardPayTransTable  = $container->get(CardPayTransTable::class);
        
        return new StatementController($cardPartnerTable, $cpStatementTable, $cardPayTransTable);
    }
}

