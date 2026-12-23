<?php

namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Card\Controller\PostpaidController;
use Card\Service\CardManager;

use Card\Model\CardInfoTable;
use Card\Model\CompanyConfigTable;
use Card\Model\CardPayTransTable;
use Card\Model\CardBatchTable;
use Base\Model\PartnerStaffTable;
use Account\Model\CardPartnerTable;
use Base\Model\CardPartnerContractTable;

class PostpaidControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $cardInfoTable          = $container->get(CardInfoTable::class);
        $companyConfigTable     = $container->get(CompanyConfigTable::class);
        $cardPayTransTable      = $container->get(CardPayTransTable::class);
        $cardBatchTable         = $container->get(CardBatchTable::class);
        $partnerStaffTable      = $container->get(PartnerStaffTable::class);
        $cardPartnerTable       = $container->get(CardPartnerTable::class);
        $cpContractTable        = $container->get(CardPartnerContractTable::class);

        $cardManager            = $container->get(CardManager::class);

        return new PostpaidController(
            $aGlobalConfig,
            $cardInfoTable,
            $companyConfigTable,
            $cardPayTransTable,
            $cardBatchTable,
            $partnerStaffTable,
            $cardPartnerTable,
            $cpContractTable,
            $cardManager
        );
    }
}
