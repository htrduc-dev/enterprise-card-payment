<?php
namespace App\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use App\Model\SettlementTable;
use App\Handler\CheckSettlementHandler;
use SynModule\Model\DriverTable;

class CheckSettlementHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $settlementTable    = $container->get( SettlementTable::class );
        $driverTable        = $container->get( DriverTable::class );
        
        return new CheckSettlementHandler($companyTable, $settlementTable, $driverTable);
    }
}

