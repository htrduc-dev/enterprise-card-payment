<?php
namespace Voucher\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Voucher\Model\VoucherCampaignStatusTable;

class VoucherCampaignStatusTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('voucher_campaign_status', $dbAdapter);
        return new VoucherCampaignStatusTable($tableGateway);
    }
}

