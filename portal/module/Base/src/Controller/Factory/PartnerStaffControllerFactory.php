<?php

namespace Base\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Base\Controller\PartnerStaffController;

use Base\Model\PartnerStaffTable;
use Card\Model\CardInfoTable;
use Account\Model\CardPartnerTable;
use Base\Model\ClientCardTable;

class PartnerStaffControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $staffTable = $container->get(PartnerStaffTable::class);
        $cardInfoTable = $container->get(CardInfoTable::class);
        $cardPartnerTable = $container->get(cardPartnerTable::class);
        $clientCardTable = $container->get(ClientCardTable::class);

        return new PartnerStaffController($staffTable, $cardInfoTable, $cardPartnerTable, $clientCardTable);
    }
}
