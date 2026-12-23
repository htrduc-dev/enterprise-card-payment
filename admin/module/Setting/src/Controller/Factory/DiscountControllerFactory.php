<?php
namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Model\DiscountTable;
use Setting\Controller\DiscountController;

class DiscountControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $discountTable = $container->get(DiscountTable::class);
        
        return new DiscountController($discountTable);
    }
}

