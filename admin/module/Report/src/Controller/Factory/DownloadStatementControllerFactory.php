<?php
namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CardPartnerReport;
use Report\Model\CPStatementReport;
use Report\Model\CardPayTransReport;
use Report\Controller\DownloadStatementController;

class DownloadStatementControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerReport = $container->get(CardPartnerReport::class);
        $cpStatementReport = $container->get(CPStatementReport::class);
        $cardPayTranReport = $container->get(CardPayTransReport::class);
        
        return new DownloadStatementController($cardPartnerReport, $cpStatementReport, $cardPayTranReport);
    }
}

