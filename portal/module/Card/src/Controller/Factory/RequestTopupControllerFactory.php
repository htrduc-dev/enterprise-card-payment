<?php

namespace Card\Controller\Factory;

use Base\Model\DiscountPrepaidTable;
use Card\Controller\RequestTopupController;
use Card\Model\CardInfoTable;
use Card\Model\RequestTopupTable;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class RequestTopupControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable = $container->get(CardInfoTable::class);
        $requestTopupTable = $container->get(RequestTopupTable::class);
        $discountPrepaidTable = $container->get(DiscountPrepaidTable::class);

        return new RequestTopupController($cardInfoTable, $requestTopupTable, $discountPrepaidTable);
    }
}