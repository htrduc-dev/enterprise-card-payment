<?php
namespace Merchant\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Merchant\Model\MerchantTable;
use Merchant\Handler\HoldVoucherHandler;
use Merchant\Model\MerVoucherCampaignTable;
use Merchant\Model\MerVoucherTable;

class HoldVoucherHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $merchantTable = $container->get( MerchantTable::class );
        $merVoucherCampaignTable = $container->get( MerVoucherCampaignTable::class );
        $merVoucherTable = $container->get( MerVoucherTable::class );
        
        return new HoldVoucherHandler($merchantTable, $merVoucherCampaignTable, $merVoucherTable);
    }
}

