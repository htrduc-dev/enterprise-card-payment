<?php
namespace App\Listener;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

class MonologListenerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aConfig = $container->get('config');
        
        return new MonologListener($aConfig);
    }
}

