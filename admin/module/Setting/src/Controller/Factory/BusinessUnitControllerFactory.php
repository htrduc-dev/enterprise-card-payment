<?php
namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Application\Model\BusinessUnitTable;
use Setting\Controller\BusinessUnitController;
use Application\Model\ProvinceTable;

class BusinessUnitControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $businessUnitTable  = $container->get(BusinessUnitTable::class);
        $provinceTable      = $container->get(ProvinceTable::class);
        
        return new BusinessUnitController($businessUnitTable, $provinceTable);
    }
}

