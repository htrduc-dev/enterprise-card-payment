<?php
namespace Application\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Application\Model\DashboardStatisticModel;
use Application\Controller\IndexController;
use Account\Model\AgencyTable;

class IndexControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dashboardStatistic         = $container->get(DashboardStatisticModel::class);
        $agencyTable                = $container->get(AgencyTable::class);
        
        return new IndexController($dashboardStatistic, $agencyTable);
    }
}

