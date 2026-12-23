<?php

namespace Report\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Report\Model\CPContractReport;

class CPContractReportFactory implements FactoryInterface
{
    function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\ReportAdapter');
        $tableGateway = new TableGateway('card_partner_contract', $dbAdapter);
        return new CPContractReport($tableGateway);
    }
}