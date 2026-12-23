<?php
namespace Account\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Laminas\Authentication\AuthenticationService;

use Account\Controller\Plugin\CurrentAccountPlugin;
use Account\Model\CardPartnerTable;

class CurrentAccountPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $partnerTable = $container->get(CardPartnerTable::class);
        $authService = $container->get(AuthenticationService::class);
        
        return new CurrentAccountPlugin($partnerTable, $authService);
    }
}

