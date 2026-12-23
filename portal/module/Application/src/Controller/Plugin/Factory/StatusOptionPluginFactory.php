<?php
namespace Application\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Card\Model\CardBatchStatusTable;
use Application\Controller\Plugin\StatusOptionPlugin;
use CardPartner\Model\CardPartnerStatusTable;
use Voucher\Model\VoucherCampaignStatusTable;

class StatusOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $cardBatchStatusTable = $container->get(CardBatchStatusTable::class);
        $cardPartnerStatusTable = $container->get(CardPartnerStatusTable::class);
        $voucherCampaignStatusTable = $container->get(VoucherCampaignStatusTable::class);
        
        return new StatusOptionPlugin($cardBatchStatusTable, $cardPartnerStatusTable, $voucherCampaignStatusTable);
    }
}

