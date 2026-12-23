<?php
namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CardPartnerReport;
use Report\Controller\CardPartnerController;
use Report\Model\CPStatementReport;
use Report\Model\CardPayTransReport;

class CardPartnerControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerReport = $container->get(CardPartnerReport::class);
        $cpStatementReport = $container->get(CPStatementReport::class);
        $cardPayTranReport = $container->get(CardPayTransReport::class);
        
        return new CardPartnerController($cardPartnerReport, $cpStatementReport, $cardPayTranReport);
    }
}

