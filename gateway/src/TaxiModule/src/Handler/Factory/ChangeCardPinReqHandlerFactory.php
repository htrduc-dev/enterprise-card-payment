<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Handler\ChangeCardPinReqHandler;
use TaxiModule\Model\OtpTable;
use App\MyLog\MySyslogUdp;

class ChangeCardPinReqHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable           = $container->get( CompanyTable::class );
        $cardInfoTable          = $container->get( CardInfoTable::class );
        $clientCardTable        = $container->get( ClientCardTable::class );
        $otpTable               = $container->get( OtpTable::class );
        $oMySyslogUdp           = $container->get( MySyslogUdp::class );
        
        return new ChangeCardPinReqHandler($companyTable, $cardInfoTable, $clientCardTable, $otpTable, $oMySyslogUdp);
    }
}

