<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Controller\FilterDataController;
use CardPartner\Model\CardPartnerStatementTable;

class FilterDataControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpTable            = $container->get(CardPartnerTable::class);
        $cpStatementTable   = $container->get(CardPartnerStatementTable::class);
        
        return new FilterDataController($cpTable, $cpStatementTable);
    }
}

