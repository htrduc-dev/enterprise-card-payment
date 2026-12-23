<?php

namespace Base\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;

use Base\Model\PartnerDepartmentTable;

class PartnerDepartmentTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('partner_department', $dbAdapter);

        return new PartnerDepartmentTable($tableGateway);
    }
}
