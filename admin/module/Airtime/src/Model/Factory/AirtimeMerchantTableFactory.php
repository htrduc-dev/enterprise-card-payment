<?php
namespace Airtime\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Airtime\Model\AirtimeMerchantTable;

class AirtimeMerchantTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\AirtimeAdapter');
        $tableGateway = new TableGateway('airtime_merchant', $dbAdapter);
        
        return new AirtimeMerchantTable($tableGateway);
    }
}

