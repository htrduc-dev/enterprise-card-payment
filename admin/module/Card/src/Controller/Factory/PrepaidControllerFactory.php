<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Controller\PrepaidController;
use Card\Model\CardBatchTable;
use Card\Service\CardManager;
use Card\Model\CardBalanceLogTable;
use Card\Model\CardPayTransTable;
use Setting\Model\CompanyConfigTable;
use CardPartner\Model\CardPartnerTable;

class PrepaidControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $cardInfoTable          = $container->get(CardInfoTable::class);
        $cardBatchTable         = $container->get(CardBatchTable::class);
        $cardPartnerTable       = $container->get(CardPartnerTable::class);
        $cardBalanceLogTable    = $container->get(CardBalanceLogTable::class);
        $cardPayTransTable      = $container->get(CardPayTransTable::class);
        $companyConfigTable     = $container->get(CompanyConfigTable::class);
        $cardManager            = $container->get(CardManager::class);
        
        return new PrepaidController($aGlobalConfig, $cardInfoTable, $cardBatchTable, $cardPartnerTable, $cardBalanceLogTable, $cardPayTransTable, $companyConfigTable, $cardManager);
    }
}

