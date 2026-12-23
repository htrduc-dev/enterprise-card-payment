<?php
namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Account\Model\AgencyTable;
use Account\Controller\FilterDataController;

class FilterDataControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $agencyTable = $container->get(AgencyTable::class);
        
        return new FilterDataController($agencyTable);
    }
}

