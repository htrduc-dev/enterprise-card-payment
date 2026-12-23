<?php
namespace SynModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SynModule\Model\DriverTable;
use SynModule\Handler\DriverHandler;

class DriverHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $driverTable = $container->get( DriverTable::class );
        
        return new DriverHandler($driverTable);
    }
}

