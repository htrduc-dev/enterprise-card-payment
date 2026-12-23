<?php

namespace Card\Controller\Factory;

use Card\Controller\GiveAwayController;
use Card\Model\CardGiveAwayTable;
use Card\Model\CardInfoTable;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class GiveAwayControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable = $container->get(CardInfoTable::class);
        $cardGiveAwayTable = $container->get(CardGiveAwayTable::class);

        return new GiveAwayController($cardInfoTable, $cardGiveAwayTable);
    }
}