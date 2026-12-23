<?php
namespace Voucher\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Voucher\Model\VoucherCampaignTable;
use Voucher\Controller\Plugin\VoucherOptionPlugin;

class VoucherOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $voucherCampaignTable = $container->get(VoucherCampaignTable::class);
        
        return new VoucherOptionPlugin($voucherCampaignTable);
    }
}

