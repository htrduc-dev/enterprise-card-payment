<?php
namespace Merchant\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Merchant\Model\MerVoucherCampaignTable;

class MerVoucherCampaignTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('voucher_campaign', $dbAdapter);
        return new MerVoucherCampaignTable($tableGateway);
    }
}

