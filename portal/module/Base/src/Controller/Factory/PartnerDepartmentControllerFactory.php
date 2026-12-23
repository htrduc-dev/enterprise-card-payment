<?php

namespace Base\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

use Base\Model\PartnerDepartmentTable;
use Base\Controller\PartnerDepartmentController;
                    
class PartnerDepartmentControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $departmentTable = $container->get(PartnerDepartmentTable::class);
        return new PartnerDepartmentController($departmentTable);
    }
}
