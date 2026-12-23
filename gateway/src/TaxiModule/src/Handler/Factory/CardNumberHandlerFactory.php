<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Handler\CardNumberHandler;
use App\MyLog\MySyslogUdp;

class CardNumberHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $cardInfoTable      = $container->get( CardInfoTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new CardNumberHandler($companyTable, $cardInfoTable, $oMySyslogUdp);
    }
}

