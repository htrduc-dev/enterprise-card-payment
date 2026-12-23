<?php
namespace TaxiModule\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use TaxiModule\Model\PartnerStaffTable;

class PartnerStaffTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('partner_staff', $dbAdapter);
        return new PartnerStaffTable($tableGateway);
    }
}

