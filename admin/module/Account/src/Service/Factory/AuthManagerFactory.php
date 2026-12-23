<?php
namespace Account\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Authentication\AuthenticationService;
use Account\Model\AgencyTable;
use Account\Service\AuthManager;
use Laminas\Session\SessionManager;
use Account\Model\FunctionsTable;
use Account\Model\RoleFunctionTable;

class AuthManagerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        
        $dbAdapter          = $container->get('Application\Db\MainAdapter');
        $aGlobalConfig      = $container->get('config');
        $authService        = $container->get(AuthenticationService::class);
        $sessionManager     = $container->get(SessionManager::class);
        $agencyTable        = $container->get(AgencyTable::class);
        $functionTable      = $container->get(FunctionsTable::class);
        $roleFunctionTable  = $container->get(RoleFunctionTable::class);
        
        return new AuthManager($aGlobalConfig, $authService, $sessionManager, $agencyTable, $functionTable, $roleFunctionTable);
    }
}

