<?php
namespace Account\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Account\Model\RoleTable;
use Account\Controller\Plugin\AccountOptionPlugin;

class AccountOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $roleTable = $container->get(RoleTable::class);
        
        return new AccountOptionPlugin($roleTable);
    }
}

