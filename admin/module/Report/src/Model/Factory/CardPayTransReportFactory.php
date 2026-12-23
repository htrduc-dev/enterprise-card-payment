<?php
namespace Report\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Report\Model\CardPayTransReport;

class CardPayTransReportFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\ReportAdapter');
        $tableGateway = new TableGateway('card_pay_trans', $dbAdapter);
        return new CardPayTransReport($tableGateway);
    }
}

