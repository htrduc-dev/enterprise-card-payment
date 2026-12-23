<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Handler\ClientCardHandler;
use App\MyLog\MySyslogUdp;

class ClientCardHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $clientCardTable    = $container->get( ClientCardTable::class );
        $companyTable       = $container->get( CompanyTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new ClientCardHandler($clientCardTable, $companyTable, $oMySyslogUdp);
    }
}

