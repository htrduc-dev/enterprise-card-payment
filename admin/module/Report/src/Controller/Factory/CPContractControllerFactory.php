<?php

namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CPContractReport;
use Report\Controller\CPContractController;

class CPContractControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpContractReport = $container->get(CPContractReport::class);
        return new CPContractController($cpContractReport);
    }
}