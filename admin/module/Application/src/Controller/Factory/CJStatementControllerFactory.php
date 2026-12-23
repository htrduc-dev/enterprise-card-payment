<?php
namespace Application\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CPStatementReport;
use Report\Model\CardPayTransReport;
use Application\Controller\CJStatementController;
use Application\Model\CronJobLogTable;

class CJStatementControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpStatementReport      = $container->get(CPStatementReport::class);
        $cardPayTranReport      = $container->get(CardPayTransReport::class);
        $cronJobLogTable        = $container->get(CronJobLogTable::class);
        
        return new CJStatementController($cpStatementReport, $cardPayTranReport, $cronJobLogTable);
    }
}

