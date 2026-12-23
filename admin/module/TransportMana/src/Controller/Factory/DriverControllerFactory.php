<?php
namespace TransportMana\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use TransportMana\Model\DriverTable;
use TransportMana\Controller\DriverController;
use TransportMana\Service\DriverManager;

class DriverControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $driverTable = $container->get(DriverTable::class);
        $driverManager = $container->get(DriverManager::class);
        
        return new DriverController($driverTable, $driverManager);
    }
}

