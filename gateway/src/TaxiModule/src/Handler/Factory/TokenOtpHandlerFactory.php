<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\OtpTable;
use TaxiModule\Handler\TokenOtpHandler;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\PartnerStaffTable;
use App\MyLog\MySyslogUdp;

class TokenOtpHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $cardInfoTable      = $container->get( CardInfoTable::class );
        $otpTable           = $container->get( OtpTable::class );
        $clientCardTable    = $container->get( ClientCardTable::class );
        $partnerStaffTable  = $container->get( PartnerStaffTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new TokenOtpHandler($companyTable, $cardInfoTable, $otpTable, $clientCardTable, $partnerStaffTable, $oMySyslogUdp);
    }
}

