<?php

namespace Report\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Report\Model\AgencyReport;

class AgencyReportFactory implements FactoryInterface
{
    function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\ReportAdapter');
        $tableGateway = new TableGateway('agency', $dbAdapter);
        return new AgencyReport($tableGateway);
    }
}