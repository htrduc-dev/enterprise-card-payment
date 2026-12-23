<?php
namespace Account\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Account\Model\CardPartnerTable;
use Account\Controller\AccountController;

class AccountControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerTable           = $container->get(CardPartnerTable::class);
        
        return new AccountController($cardPartnerTable);
    }
}

