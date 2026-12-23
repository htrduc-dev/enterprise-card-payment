<?php
namespace Merchant\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Merchant\Model\MerchantTable;

class MerchantTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('merchant', $dbAdapter);
        return new MerchantTable($tableGateway);
    }
}

