<?php
namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Model\MerchantTable;
use Setting\Controller\MerchantController;

class MerchantControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $merchantTable = $container->get(MerchantTable::class);
        
        return new MerchantController($merchantTable);
    }
}

