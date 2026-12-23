<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Handler\TokenizationPaymentHandler;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Model\ClientCardTable;
use App\MyLog\MySyslogUdp;

class TokenizationPaymentHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $cardInfoTable      = $container->get( CardInfoTable::class );
        $cardPayTransTable  = $container->get( CardPayTransTable::class );
        $clientCardTable    = $container->get( ClientCardTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new TokenizationPaymentHandler($companyTable, $cardInfoTable, $cardPayTransTable, $clientCardTable, $oMySyslogUdp);
    }
}

