<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use CardPartner\Model\CardPartnerTable;
use Card\Service\CardManager;
use Card\Controller\ImportController;
use Application\Model\ImportFileTable;
use Card\Model\ImportCardDetailTable;
use Card\Model\CardBatchTable;


class ImportControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $importFileTable        = $container->get(ImportFileTable::class);
        $importDetailTable      = $container->get(ImportCardDetailTable::class);
        $cardInfoTable          = $container->get(CardInfoTable::class);
        $cardPartnerTable       = $container->get(CardPartnerTable::class);
        $cardBatchTable         = $container->get(CardBatchTable::class);
        $cardManager            = $container->get(CardManager::class);
        
        return new ImportController($aGlobalConfig, $importFileTable, $importDetailTable, $cardInfoTable, $cardPartnerTable, $cardBatchTable, $cardManager);
    }
}

