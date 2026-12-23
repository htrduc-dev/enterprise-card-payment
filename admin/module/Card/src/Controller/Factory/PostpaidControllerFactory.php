<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Controller\PostpaidController;
use Card\Service\CardManager;
use Card\Model\CardBatchTable;
use CardPartner\Model\CardPartnerTable;
use Card\Model\CardPayTransTable;
use Setting\Model\CompanyConfigTable;


class PostpaidControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $cardInfoTable          = $container->get(CardInfoTable::class);
        $cardBatchTable         = $container->get(CardBatchTable::class);
        $cardPartnerTable       = $container->get(CardPartnerTable::class);
        $cardPayTransTable      = $container->get(CardPayTransTable::class);
        $companyConfigTable     = $container->get(CompanyConfigTable::class);
        $cardManager            = $container->get(CardManager::class);
        
        return new PostpaidController($aGlobalConfig, $cardInfoTable, $cardBatchTable, $cardPartnerTable, $cardPayTransTable, $companyConfigTable, $cardManager);
    }
}

