<?php

namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\AgencyReport;
use Report\Controller\AgencyController;

class AgencyControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $agencyReport = $container->get(AgencyReport::class);
        return new AgencyController($agencyReport);
    }
}