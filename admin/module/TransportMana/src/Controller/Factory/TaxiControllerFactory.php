<?php
namespace TransportMana\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use TransportMana\Model\TaxiTable;
use TransportMana\Controller\TaxiController;

class TaxiControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $taxiTable = $container->get(TaxiTable::class);
        return new TaxiController($taxiTable);
    }
}

