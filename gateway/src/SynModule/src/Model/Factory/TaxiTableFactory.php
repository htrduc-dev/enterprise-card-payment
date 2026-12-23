<?php
namespace SynModule\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use SynModule\Model\TaxiTable;

class TaxiTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('taxi', $dbAdapter);
        return new TaxiTable($tableGateway);
    }
}
