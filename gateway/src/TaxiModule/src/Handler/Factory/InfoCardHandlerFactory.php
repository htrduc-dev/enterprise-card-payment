<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Handler\InfoCardHandler;
use App\MyLog\MySyslogUdp;

class InfoCardHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $clientCardTable    = $container->get( ClientCardTable::class );
        $cardInfoTable      = $container->get( CardInfoTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new InfoCardHandler($companyTable, $clientCardTable, $cardInfoTable, $oMySyslogUdp);
    }
}

