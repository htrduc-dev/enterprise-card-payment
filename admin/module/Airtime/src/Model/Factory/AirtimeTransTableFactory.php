<?php
namespace Airtime\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Airtime\Model\AirtimeTransTable;

class AirtimeTransTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\AirtimeAdapter');
        $tableGateway = new TableGateway('airtime_trans', $dbAdapter);
        
        return new AirtimeTransTable($tableGateway);
    }
}

