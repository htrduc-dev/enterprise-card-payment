<?php
namespace Card\Controller\Factory;

use Card\Service\CardManager;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Controller\CardController;
use CardPartner\Model\CardPartnerTable;

class CardControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable = $container->get(CardInfoTable::class);
        $cardPartnerTable = $container->get(CardPartnerTable::class);
        $cardManager = $container->get(CardManager::class);
        
        return new CardController($cardInfoTable, $cardPartnerTable, $cardManager);
    }
}

