<?php
namespace LookupInfo\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Voucher\Model\VoucherTable;
use LookupInfo\Controller\VoucherController;
use LookupInfo\Model\VoucherTransLookup;

class VoucherControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $voucherTable = $container->get(VoucherTable::class);
        $voucherTransLookup = $container->get(VoucherTransLookup::class);
        
        return new VoucherController($voucherTable, $voucherTransLookup);
    }
}

