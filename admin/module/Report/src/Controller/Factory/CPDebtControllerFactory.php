<?php
namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CardPartnerReport;
use Report\Model\CPStatementReport;
use Report\Controller\CPDebtController;

class CPDebtControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpReport               = $container->get(CardPartnerReport::class);
        $cpStatementReport      = $container->get(CPStatementReport::class);
        
        return new CPDebtController($cpReport, $cpStatementReport);
    }
}

