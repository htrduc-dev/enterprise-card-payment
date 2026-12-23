<?php

namespace Base\Model\Factory;

use Base\Model\DiscountPrepaidTable;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\ServiceManager\Factory\FactoryInterface;

class DiscountPrepaidTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('discount_prepaid', $dbAdapter);

        return new DiscountPrepaidTable($tableGateway);
    }
}