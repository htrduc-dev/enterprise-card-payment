<?php

namespace Card\Model\Factory;

use Card\Model\RequestTopupTable;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\ServiceManager\Factory\FactoryInterface;

class RequestTopupTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('request_topup', $dbAdapter);

        return new RequestTopupTable($tableGateway);
    }
}