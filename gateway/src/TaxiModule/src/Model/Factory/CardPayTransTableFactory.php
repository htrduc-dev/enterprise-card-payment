<?php
namespace TaxiModule\Model\Factory;

use Psr\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use TaxiModule\Model\CardPayTransTable;

class CardPayTransTableFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_pay_trans', $dbAdapter);
        return new CardPayTransTable($tableGateway);
    }
}

