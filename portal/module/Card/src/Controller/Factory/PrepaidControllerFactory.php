<?php

namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Card\Controller\PrepaidController;
use Card\Service\CardManager;

use Card\Model\CardInfoTable;
use Card\Model\CompanyConfigTable;
use Card\Model\CardBalanceLogTable;
use Card\Model\CardPayTransTable;
use Card\Model\CardBatchTable;
use Base\Model\PartnerStaffTable;
use Base\Model\CardPartnerContractTable;

class PrepaidControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $cardInfoTable          = $container->get(CardInfoTable::class);
        $companyConfigTable     = $container->get(CompanyConfigTable::class);
        $cardBalanceLogTable    = $container->get(CardBalanceLogTable::class);
        $cardPayTransTable      = $container->get(CardPayTransTable::class);
        $cardBatchTable         = $container->get(CardBatchTable::class);
        $partnerStaffTable      = $container->get(PartnerStaffTable::class);
        $cpContractTable        = $container->get(CardPartnerContractTable::class);
        $cardManager            = $container->get(CardManager::class);

        return new PrepaidController(
            $aGlobalConfig,
            $cardInfoTable,
            $companyConfigTable,
            $cardBalanceLogTable,
            $cardPayTransTable,
            $cardBatchTable,
            $partnerStaffTable,
            $cpContractTable,
            $cardManager
        );
    }
}
