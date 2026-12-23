<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use SynModule\Model\DriverTable;
use TaxiModule\Handler\InfoDriverHandler;
use App\MyLog\MySyslogUdp;

class InfoDriverHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $driverTable        = $container->get( DriverTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new InfoDriverHandler($companyTable, $driverTable, $oMySyslogUdp);
    }
}

