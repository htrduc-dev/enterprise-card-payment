<?php

namespace Voucher\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Voucher\Model\VoucherTable;
use Voucher\Controller\VoucherController;
use Voucher\Model\VoucherCampaignTable;
use Application\Model\CompanyTable;
use Voucher\Service\VoucherManager;
use Voucher\Model\VoucherTransTable;
use Setting\Model\CompanyConfigTable;
use Voucher\Model\VoucherBankTable;


class VoucherControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $voucherTable           = $container->get(VoucherTable::class);
        $voucherTransTable      = $container->get(VoucherTransTable::class);
        $voucherCampaignTable   = $container->get(VoucherCampaignTable::class);
        $companyTable           = $container->get(CompanyTable::class);
        $companyConfigTable     = $container->get(CompanyConfigTable::class);
        $voucherManager         = $container->get(VoucherManager::class);
        $voucherBankTable       = $container->get(VoucherBankTable::class);


        return new VoucherController($aGlobalConfig, $voucherTable, $voucherTransTable, $voucherCampaignTable, $companyTable, $companyConfigTable, $voucherManager, $voucherBankTable);
    }
}