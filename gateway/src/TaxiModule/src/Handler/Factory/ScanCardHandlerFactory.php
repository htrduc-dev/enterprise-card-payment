<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Handler\ScanCardHandler;
use TaxiModule\Model\CardInfoTable;

class ScanCardHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $cardInfoTable = $container->get( CardInfoTable::class );
        
        return new ScanCardHandler($cardInfoTable);
    }
}

