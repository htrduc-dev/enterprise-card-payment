<?php

namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Controller\LogSystemController;
use Setting\Model\FunctionTable;


class LogSystemControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $functionTable = $container->get(FunctionTable::class);

        return new LogSystemController($aGlobalConfig, $functionTable);
    }
}