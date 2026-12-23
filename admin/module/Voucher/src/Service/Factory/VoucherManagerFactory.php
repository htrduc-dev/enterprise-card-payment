<?php
namespace Voucher\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Voucher\Model\VoucherTable;
use Application\Model\CompanyTable;
use Voucher\Service\VoucherManager;

class VoucherManagerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $voucherTable = $container->get(VoucherTable::class);
        $companyTable = $container->get(CompanyTable::class);
        
        return new VoucherManager($voucherTable, $companyTable);
    }
}

