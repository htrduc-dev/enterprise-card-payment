<?php

namespace Base\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;

use Base\Model\PartnerStaffTable;
use Base\Controller\Plugin\PartnerStaffOptionPlugin;

class PartnerStaffOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $staffTable = $container->get(PartnerStaffTable::class);

        return new PartnerStaffOptionPlugin($staffTable);
    }
}
