<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOVoucherCampaignTable;
use HeadOffice\Model\HOVoucherTable;
use HeadOffice\Controller\VoucherController;
use HeadOffice\Model\HOVoucherTransTable;

class VoucherControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoVoucherTable = $container->get(HOVoucherTable::class);
        $hoVoucherCampaignTable = $container->get(HOVoucherCampaignTable::class);
        $hoVoucherTransTable = $container->get(HOVoucherTransTable::class);
        
        return new VoucherController($hoVoucherTable, $hoVoucherCampaignTable, $hoVoucherTransTable);
    }
}

