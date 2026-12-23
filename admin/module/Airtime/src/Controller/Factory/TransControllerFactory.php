<?php
namespace Airtime\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Airtime\Model\AirtimeMerchantTable;
use Airtime\Model\AirtimeTransTable;
use Airtime\Controller\TransController;

class TransControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $atMerchantTable    = $container->get(AirtimeMerchantTable::class);
        $atTransTable       = $container->get(AirtimeTransTable::class);
        
        return new TransController($atMerchantTable, $atTransTable);
    }
}

