<?php

namespace Base\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Base\Controller\ImportPartnerStaffController;
use Base\Model\PartnerStaffTable;
use Account\Model\CardPartnerTable;


class ImportPartnerStaffControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $staffTable = $container->get(PartnerStaffTable::class);
        $cardPartnerTable = $container->get(cardPartnerTable::class);

        return new ImportPartnerStaffController($staffTable,$cardPartnerTable);
    }
}
