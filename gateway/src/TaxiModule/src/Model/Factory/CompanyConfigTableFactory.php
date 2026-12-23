<?php
namespace TaxiModule\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use TaxiModule\Model\CompanyConfigTable;

class CompanyConfigTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('company_config', $dbAdapter);
        return new CompanyConfigTable($tableGateway);
    }
}

