<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Handler\ClientPaymentHandler;
use App\MyLog\MySyslogUdp;

class ClientPaymentHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable           = $container->get( CompanyTable::class );
        $cardInfoTable          = $container->get( CardInfoTable::class );
        $cardPayTransTable      = $container->get( CardPayTransTable::class );
        $oMySyslogUdp           = $container->get( MySyslogUdp::class );
        
        return new ClientPaymentHandler($companyTable, $cardInfoTable, $cardPayTransTable, $oMySyslogUdp);
    }
}

