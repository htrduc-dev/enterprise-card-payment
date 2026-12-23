<?php

namespace HeadOffice\Controller\Factory;

use HeadOffice\Controller\CardWarehouseController;
use HeadOffice\Model\HOCardWarehouseTable;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class CardWarehouseControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoCardWarehouseTable = $container->get(HoCardWarehouseTable::class);

        return new CardWarehouseController($hoCardWarehouseTable);
    }
}