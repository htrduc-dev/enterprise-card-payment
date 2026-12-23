<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCPRegisterTable;
use HeadOffice\Controller\CPRegisterInfoController;


class CPRegisterInfoControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoCPRegisterTable = $container->get(HOCPRegisterTable::class);
        
        return new CPRegisterInfoController($hoCPRegisterTable);
    }
}

