<?php
namespace App\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use App\Model\SettlementTable;
use App\Handler\ApplySettlementHandler;

class ApplySettlementHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $settlementTable    = $container->get( SettlementTable::class );
        
        return new ApplySettlementHandler($companyTable, $settlementTable);
    }
}

