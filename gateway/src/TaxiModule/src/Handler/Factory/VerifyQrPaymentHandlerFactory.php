<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\QrGeneratorTable;
use TaxiModule\Service\QrGeneratorService;
use App\MyLog\MySyslogUdp;
use TaxiModule\Handler\VerifyQrPaymentHandler;

class VerifyQrPaymentHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable           = $container->get( CompanyTable::class );
        $cardInfoTable          = $container->get( CardInfoTable::class );
        $cardPayTransTable      = $container->get( CardPayTransTable::class );
        $clientCardTable        = $container->get( ClientCardTable::class );
        $qrGeneratorTable       = $container->get( QrGeneratorTable::class );
        $qrGeneratorService     = $container->get( QrGeneratorService::class );
        $oMySyslogUdp           = $container->get( MySyslogUdp::class );
        
        return new VerifyQrPaymentHandler($companyTable, $cardInfoTable, $cardPayTransTable, $clientCardTable, $qrGeneratorTable, $qrGeneratorService, $oMySyslogUdp);
    }
}

