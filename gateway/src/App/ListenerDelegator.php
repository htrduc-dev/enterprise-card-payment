<?php
namespace App;

use Laminas\ServiceManager\Factory\DelegatorFactoryInterface;
use Interop\Container\ContainerInterface;
use App\Listener\MonologListener;

class ListenerDelegator implements DelegatorFactoryInterface
{
    public function __invoke(ContainerInterface $container, $name, callable $callback, array $options = null)
    {
        $listener = $container->get(MonologListener::class);
        
        /** @var \Laminas\Stratigility\Middleware\ErrorHandler $errorHandler */
        $errorHandler = $callback();
        
        if ( $listener->isEnabled() === true ) {
            $errorHandler->attachListener($listener);
        }
        
        return $errorHandler;
    }
}

