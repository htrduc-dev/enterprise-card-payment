<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Handler\QueryTransHandler;
use App\MyLog\MySyslogUdp;

class QueryTransHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable           = $container->get( CompanyTable::class );
        $cardPayTransTable      = $container->get( CardPayTransTable::class );
        $oMySyslogUdp           = $container->get( MySyslogUdp::class );
        
        return new QueryTransHandler($companyTable, $cardPayTransTable, $oMySyslogUdp);
    }
}

