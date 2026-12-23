<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Handler\TokenPinHandler;
use App\MyLog\MySyslogUdp;

class TokenPinHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable           = $container->get( CompanyTable::class );
        $cardInfoTable          = $container->get( CardInfoTable::class );
        $clientCardTable        = $container->get( ClientCardTable::class );
        $oMySyslogUdp           = $container->get( MySyslogUdp::class );
        
        return new TokenPinHandler($companyTable, $cardInfoTable, $clientCardTable, $oMySyslogUdp);
    }
}

