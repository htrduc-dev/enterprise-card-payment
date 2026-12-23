<?php
namespace SynModule\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use SynModule\Model\DriverTable;

class DriverTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('driver', $dbAdapter);
        return new DriverTable($tableGateway);
    }
}

