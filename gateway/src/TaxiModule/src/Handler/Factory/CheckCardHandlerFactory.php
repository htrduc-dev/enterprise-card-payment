<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Handler\CheckCardHandler;
use App\MyLog\MySyslogUdp;

class CheckCardHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $cardInfoTable      = $container->get( CardInfoTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new CheckCardHandler($companyTable, $cardInfoTable, $oMySyslogUdp);
    }
}

