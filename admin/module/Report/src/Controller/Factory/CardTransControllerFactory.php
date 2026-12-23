<?php

namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CardPayTransReport;
use Report\Controller\CardTransController;
use Report\Model\CardRefundTransReport;
use Report\Model\CardPayOfflineReport;
use Report\Model\CardPartnerReport;

class CardTransControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPayTranReport      = $container->get(CardPayTransReport::class);
        $cardRefundTransReport  = $container->get(CardRefundTransReport::class);
        $cardPayOfflineReport   = $container->get(CardPayOfflineReport::class);
        $cardPartnerReport      = $container->get(CardPartnerReport::class);
        
        return new CardTransController($cardPayTranReport, $cardRefundTransReport, $cardPayOfflineReport, $cardPartnerReport);
    }
}
