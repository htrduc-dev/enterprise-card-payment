<?php
namespace TaxiModule\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use TaxiModule\Model\VoucherTable;

class VoucherTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('voucher', $dbAdapter);
        return new VoucherTable($tableGateway);
    }
}
