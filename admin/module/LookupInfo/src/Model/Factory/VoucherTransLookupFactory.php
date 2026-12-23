<?php
namespace LookupInfo\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use LookupInfo\Model\VoucherTransLookup;

class VoucherTransLookupFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('voucher_trans', $dbAdapter);
        return new VoucherTransLookup($tableGateway);
    }
}

