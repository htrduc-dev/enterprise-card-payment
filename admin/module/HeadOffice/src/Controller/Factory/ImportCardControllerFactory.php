<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\ImportCardTable;
use HeadOffice\Model\HOCardInfoTable;
use HeadOffice\Controller\ImportCardController;
use HeadOffice\Model\HOCardPartnerTable;
use Card\Service\CardManager;
use HeadOffice\Model\HOCardPartnerContractTable;

class ImportCardControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $importCardTable        = $container->get(ImportCardTable::class);
        $hoCardInfoTable        = $container->get(HOCardInfoTable::class);
        $hoCardPartnerTable     = $container->get(HOCardPartnerTable::class);
        $hoCPContractTable      = $container->get(HOCardPartnerContractTable::class);
        $cardManager            = $container->get(CardManager::class);
        
        return new ImportCardController($aGlobalConfig, $importCardTable, $hoCardInfoTable, $hoCardPartnerTable, $hoCPContractTable, $cardManager);
    }
}

