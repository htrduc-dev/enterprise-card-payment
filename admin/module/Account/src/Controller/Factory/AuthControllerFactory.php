<?php
namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Account\Model\AgencyTable;
use Account\Service\AuthManager;
use Account\Controller\AuthController;

class AuthControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $agencyTable            = $container->get(AgencyTable::class);
        $authManager            = $container->get(AuthManager::class);
        
        return new AuthController($aGlobalConfig, $agencyTable, $authManager);
    }
}

