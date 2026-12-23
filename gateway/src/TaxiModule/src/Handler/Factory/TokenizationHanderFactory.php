<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Handler\TokenizationHander;
use TaxiModule\Model\PartnerStaffTable;
use App\MyLog\MySyslogUdp;

class TokenizationHanderFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $clientCardTable        = $container->get( ClientCardTable::class );
        $cardInfoTable          = $container->get( CardInfoTable::class );
        $companyTable           = $container->get( CompanyTable::class );
        $partnerStaffTable      = $container->get( PartnerStaffTable::class );
        $oMySyslogUdp           = $container->get( MySyslogUdp::class );
        
        return new TokenizationHander($clientCardTable, $cardInfoTable, $companyTable, $partnerStaffTable, $oMySyslogUdp);
    }
}

