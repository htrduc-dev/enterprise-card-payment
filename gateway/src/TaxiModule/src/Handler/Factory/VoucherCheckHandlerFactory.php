<?php
namespace TaxiModule\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\VoucherTable;
use TaxiModule\Model\VoucherCheckTable;
use TaxiModule\Handler\VoucherCheckHandler;
use App\MyLog\MySyslogUdp;

class VoucherCheckHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $companyTable       = $container->get( CompanyTable::class );
        $voucherTable       = $container->get( VoucherTable::class );
        $voucherCheckTable  = $container->get( VoucherCheckTable::class );
        $oMySyslogUdp       = $container->get( MySyslogUdp::class );
        
        return new VoucherCheckHandler($companyTable, $voucherTable, $voucherCheckTable, $oMySyslogUdp);
    }
}

