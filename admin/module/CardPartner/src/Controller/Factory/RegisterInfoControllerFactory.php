<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CPRegisterTable;
use CardPartner\Controller\RegisterInfoController;

class RegisterInfoControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpRegisterTable = $container->get(CPRegisterTable::class);
        
        return new RegisterInfoController($cpRegisterTable);
    }
}

