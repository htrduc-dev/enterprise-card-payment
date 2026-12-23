<?php

namespace Voucher\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Voucher\Model\VoucherBankTable;

class VoucherBankTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('voucher_bank', $dbAdapter);
        return new VoucherBankTable($tableGateway);
    }
}