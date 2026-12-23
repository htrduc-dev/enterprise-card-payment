<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Model\CardBatchTable;
use CardPartner\Model\CardPartnerTable;
use Card\Controller\BatchController;
use Card\Service\CardManager;

class BatchControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable      = $container->get(CardInfoTable::class);
        $cardBatchTable     = $container->get(CardBatchTable::class);
        $cardPartnerTable   = $container->get(CardPartnerTable::class);
        $cardManager        = $container->get(CardManager::class);
        
        return new BatchController($cardInfoTable, $cardBatchTable, $cardPartnerTable, $cardManager);
    }
}

