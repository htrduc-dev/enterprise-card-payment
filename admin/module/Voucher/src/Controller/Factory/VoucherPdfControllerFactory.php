<?php

namespace Voucher\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Voucher\Model\VoucherTable;
use Voucher\Service\VoucherManager;
use Voucher\Controller\VoucherPdfController;
use Setting\Model\CompanyConfigTable;

class VoucherPdfControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $voucherTable           = $container->get(VoucherTable::class);
        $voucherManager         = $container->get(VoucherManager::class);
        $companyConfigTable     = $container->get(CompanyConfigTable::class);

        return new VoucherPdfController($aGlobalConfig, $voucherTable, $voucherManager, $companyConfigTable);
    }
}