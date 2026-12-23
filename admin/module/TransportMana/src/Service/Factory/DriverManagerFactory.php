<?php
namespace TransportMana\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use TransportMana\Model\DriverTable;
use TransportMana\Service\DriverManager;

class DriverManagerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $driverTable = $container->get(DriverTable::class);
        
        return new DriverManager($driverTable);
    }
}

