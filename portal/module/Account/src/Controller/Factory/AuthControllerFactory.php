<?php

namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Account\Service\AuthManager;
use Account\Controller\AuthController;

use Account\Model\CardPartnerTable;

class AuthControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $partnerTable = $container->get(CardPartnerTable::class);
        $authManager = $container->get(AuthManager::class);
        return new AuthController($partnerTable, $authManager);
    }
}
