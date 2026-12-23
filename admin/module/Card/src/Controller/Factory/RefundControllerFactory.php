<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardRefundTransTable;
use Card\Model\CardPayTransTable;
use Card\Controller\RefundController;

class RefundControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardRefundTransTable           = $container->get(CardRefundTransTable::class);
        $cardPayTransTable              = $container->get(CardPayTransTable::class);
        
        return new RefundController($cardRefundTransTable, $cardPayTransTable);
    }
}

