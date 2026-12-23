<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use SynModule\Model\DriverTable;
use TaxiModule\Handler\QrDriverHandler;
use App\MyLog\MySyslogUdp;

class QrDriverHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $driverTable        = $container->get( DriverTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new QrDriverHandler($companyTable, $driverTable, $oMySyslogUdp);
    }
}

