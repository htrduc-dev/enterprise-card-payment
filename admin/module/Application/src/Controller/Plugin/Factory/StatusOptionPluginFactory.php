<?php
namespace Application\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Card\Model\CardBatchStatusTable;
use Application\Controller\Plugin\StatusOptionPlugin;
use CardPartner\Model\CardPartnerStatusTable;
use Voucher\Model\VoucherCampaignStatusTable;
use Card\Model\CardStatusTable;
use CardPartner\Model\ContractStatusTable;

class StatusOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $cardStatusTable = $container->get(CardStatusTable::class);
        $cardBatchStatusTable = $container->get(CardBatchStatusTable::class);
        $cardPartnerStatusTable = $container->get(CardPartnerStatusTable::class);
        $voucherCampaignStatusTable = $container->get(VoucherCampaignStatusTable::class);
        $cpContractStatusTable = $container->get(ContractStatusTable::class);
        
        return new StatusOptionPlugin($cardStatusTable, $cardBatchStatusTable, $cardPartnerStatusTable, $voucherCampaignStatusTable, $cpContractStatusTable);
    }
}

