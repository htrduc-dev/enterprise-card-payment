<?php
namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Model\DiscountTable;
use Setting\Model\DiscountDetailTable;
use Setting\Controller\DiscountDetailController;

class DiscountDetailControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $discountTable = $container->get(DiscountTable::class);
        $discountDetailTable = $container->get(DiscountDetailTable::class);
        
        return new DiscountDetailController($discountTable, $discountDetailTable);
    }
}

