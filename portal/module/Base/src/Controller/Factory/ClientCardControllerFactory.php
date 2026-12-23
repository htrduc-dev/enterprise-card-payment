<?php

namespace Base\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Base\Model\ClientCardTable;
use Base\Controller\ClientCardController;

class ClientCardControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $clientTable = $container->get(ClientCardTable::class);
        return new ClientCardController($clientTable);
    }
}
