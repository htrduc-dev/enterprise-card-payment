<?php
namespace Merchant\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Merchant\Model\MerVoucherTable;

class MerVoucherTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('voucher', $dbAdapter);
        return new MerVoucherTable($tableGateway);
    }
}

