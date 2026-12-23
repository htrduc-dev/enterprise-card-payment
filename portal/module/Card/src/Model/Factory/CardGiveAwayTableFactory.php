<?php

namespace Card\Model\Factory;

use Card\Model\CardGiveAwayTable;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\ServiceManager\Factory\FactoryInterface;

class CardGiveAwayTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_give_away', $dbAdapter);

        return new CardGiveAwayTable($tableGateway);
    }
}