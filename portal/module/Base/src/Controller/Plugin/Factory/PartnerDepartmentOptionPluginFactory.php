<?php

namespace Base\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;

use Base\Model\PartnerDepartmentTable;
use Base\Controller\Plugin\PartnerDepartmentOptionPlugin;

class PartnerDepartmentOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $departmentTable = $container->get(PartnerDepartmentTable::class);

        return new PartnerDepartmentOptionPlugin($departmentTable);
    }
}
