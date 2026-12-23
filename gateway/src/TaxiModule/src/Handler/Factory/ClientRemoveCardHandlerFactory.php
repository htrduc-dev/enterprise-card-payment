<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Handler\ClientRemoveCardHandler;
use App\MyLog\MySyslogUdp;

class ClientRemoveCardHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $clientCardTable    = $container->get( ClientCardTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new ClientRemoveCardHandler($companyTable, $clientCardTable, $oMySyslogUdp);
    }
}

