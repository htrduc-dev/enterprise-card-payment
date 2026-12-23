<?php
namespace Airtime\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Airtime\Model\AirtimeTopupTable;

class AirtimeTopupTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\AirtimeAdapter');
        $tableGateway = new TableGateway('airtime_topup', $dbAdapter);
        
        return new AirtimeTopupTable($tableGateway);
    }
}

