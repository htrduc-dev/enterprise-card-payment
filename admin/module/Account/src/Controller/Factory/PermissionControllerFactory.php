<?php
namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Account\Model\FunctionsTable;
use Account\Model\RoleFunctionTable;
use Account\Controller\PermissionController;

class PermissionControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $functionsTable = $container->get(FunctionsTable::class);
        $roleFunctionTable = $container->get(RoleFunctionTable::class);
        
        return new PermissionController($functionsTable, $roleFunctionTable);
    }
}

