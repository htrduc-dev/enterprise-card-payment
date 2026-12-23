<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Application\Model\BusinessUnitTable;
use HeadOffice\Controller\BusinessUnitController;

class BusinessUnitControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $businessUnitTable = $container->get(BusinessUnitTable::class);
        
        return new BusinessUnitController($businessUnitTable);
    }
}

