<?php
namespace App\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use App\Model\SettlementTable;

class SettlementTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('settlement', $dbAdapter);
        return new SettlementTable($tableGateway);
    }
}

