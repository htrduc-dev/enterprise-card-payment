<?php

namespace Base\Model\Factory;

use Base\Model\DiscountPrepaidClientTable;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\ServiceManager\Factory\FactoryInterface;

class DiscountPrepaidClientTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('discount_prepaid_client', $dbAdapter);

        return new DiscountPrepaidClientTable($tableGateway);
    }
}