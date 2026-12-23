<?php
namespace LookupInfo\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use LookupInfo\Model\ClientCardTable;
use LookupInfo\Controller\ClientCardController;

class ClientCardControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $clientCardTable = $container->get(ClientCardTable::class);
        
        return new ClientCardController($clientCardTable);
    }
}

