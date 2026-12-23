<?php
namespace WebApp\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use WebApp\Model\CPRegInfTable;

class CPRegInfTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_partner_reg_inf', $dbAdapter);
        return new CPRegInfTable($tableGateway);
    }
}

