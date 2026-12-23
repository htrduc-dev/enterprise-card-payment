<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\VoucherTable;
use TaxiModule\Model\VoucherTransTable;
use TaxiModule\Handler\VoucherTransHandler;
use App\MyLog\MySyslogUdp;

class VoucherTransHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $voucherTable       = $container->get( VoucherTable::class );
        $voucherTransTable  = $container->get( VoucherTransTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new VoucherTransHandler($companyTable, $voucherTable, $voucherTransTable, $oMySyslogUdp);
    }
}

