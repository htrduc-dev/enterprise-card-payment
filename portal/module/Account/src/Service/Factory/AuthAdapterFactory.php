<?php

namespace Account\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Account\Service\AuthAdapter;

use Account\Model\CardPartnerTable;

class AuthAdapterFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $partnerTable = $container->get(CardPartnerTable::class);
        return new AuthAdapter($partnerTable);
    }
}
