<?php
namespace LookupInfo\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Service\CardManager;
use LookupInfo\Controller\CardInfoController;

class CardInfoControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable = $container->get(CardInfoTable::class);
        $cardManager = $container->get(CardManager::class);
        
        return new CardInfoController($cardInfoTable, $cardManager);
    }
}

