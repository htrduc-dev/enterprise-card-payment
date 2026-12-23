<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardPayOfflineTable;
use Card\Controller\PayOfflineController;
use Card\Service\CardManager;
use Card\Model\CardInfoTable;
use TransportMana\Model\TaxiTable;
use TransportMana\Model\DriverTable;
use Card\Model\CardPayTransTable;
use Application\Model\CompanyTable;


class PayOfflineControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $companyTable               = $container->get(CompanyTable::class);
        $cardPayOfflineTable        = $container->get(CardPayOfflineTable::class);
        $cardInfoTable              = $container->get(CardInfoTable::class);
        $taxiTable                  = $container->get(TaxiTable::class);
        $driverTable                = $container->get(DriverTable::class);
        $cardPayTransTable          = $container->get(CardPayTransTable::class);
        $cardManager                = $container->get(CardManager::class);
        
        return new PayOfflineController($companyTable, $cardPayOfflineTable, $cardInfoTable, $taxiTable, $driverTable, $cardPayTransTable, $cardManager);
    }
}

