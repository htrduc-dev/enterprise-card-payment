<?php
namespace Voucher\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Voucher\Model\VoucherCampaignTable;
use Voucher\Controller\CampaignController;
use Voucher\Model\VoucherTable;

class CampaignControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $voucherTable           = $container->get(VoucherTable::class);
        $voucherCampaignTable   = $container->get(VoucherCampaignTable::class);
        
        return new CampaignController($voucherTable, $voucherCampaignTable);
    }
}

