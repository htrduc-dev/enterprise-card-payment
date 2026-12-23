<?php

namespace Account\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Authentication\AuthenticationService;
use Laminas\Session\SessionManager;

use Account\Service\AuthManager;

use Account\Model\CardPartnerTable;
use Account\Model\FunctionsTable;


class AuthManagerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $authService = $container->get(AuthenticationService::class);
        $sessionManager = $container->get(SessionManager::class);

        $partnerTable = $container->get(CardPartnerTable::class);
        $functionTable = $container->get(FunctionsTable::class);

        return new AuthManager($authService, $sessionManager, $partnerTable, $functionTable);
    }
}
