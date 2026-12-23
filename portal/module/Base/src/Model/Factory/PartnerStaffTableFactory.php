<?php

namespace Base\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;

use Base\Model\PartnerStaffTable;

class PartnerStaffTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('partner_staff', $dbAdapter);

        return new PartnerStaffTable($tableGateway);
    }
}
