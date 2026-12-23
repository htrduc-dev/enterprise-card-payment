<?php

namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Card\Controller\CardController;
use Card\Model\CardInfoTable;
use Base\Model\PartnerStaffTable;
use Card\Service\CardManager;

class CardControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable          = $container->get(CardInfoTable::class);
        $partnerStaffTable      = $container->get(PartnerStaffTable::class);
        $cardManager            = $container->get(CardManager::class);
        
        return new CardController($cardInfoTable, $partnerStaffTable, $cardManager);
    }
}
