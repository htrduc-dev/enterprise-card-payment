<?php
namespace Account\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Account\Model\AgencyTable;
use Laminas\Authentication\AuthenticationService;
use Account\Controller\Plugin\CurrentAccountPlugin;
use Account\Model\RoleTable;
use Account\Service\AuthManager;

class CurrentAccountPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $agencyTable    = $container->get(AgencyTable::class);
        $roleTable      = $container->get(RoleTable::class);
        $authService    = $container->get(AuthenticationService::class);
        $authManager    = $container->get(AuthManager::class);
        
        return new CurrentAccountPlugin($agencyTable, $roleTable, $authService, $authManager);
    }
}

