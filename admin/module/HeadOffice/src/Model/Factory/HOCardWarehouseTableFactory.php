<?php

namespace HeadOffice\Model\Factory;

use HeadOffice\Model\HOCardWarehouseTable;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\ServiceManager\Factory\FactoryInterface;

class HOCardWarehouseTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_warehouse', $dbAdapter);

        return new HOCardWarehouseTable($tableGateway);
    }
}