<?php
namespace Airtime\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Airtime\Model\AirtimeMerchantTable;
use Airtime\Controller\MerchantController;
use Airtime\Model\AirtimeTopupTable;
use Setting\Model\MerchantTable;

class MerchantControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $merchantTable      = $container->get(MerchantTable::class);
        $atMerchantTable    = $container->get(AirtimeMerchantTable::class);
        $atTopupTable       = $container->get(AirtimeTopupTable::class);
        
        return new MerchantController($merchantTable, $atMerchantTable, $atTopupTable);
    }
}

