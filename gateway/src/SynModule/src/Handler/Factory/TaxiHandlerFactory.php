<?php
namespace SynModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SynModule\Model\TaxiTable;
use SynModule\Handler\TaxiHandler;

class TaxiHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $taxiTable = $container->get(TaxiTable::class );
        
        return new TaxiHandler($taxiTable);
    }
}

