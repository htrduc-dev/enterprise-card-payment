<?php
namespace Account\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Account\Model\AgencyTable;
use Account\Service\AuthAdapter;

class AuthAdapterFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig      = $container->get('config');
        $agencyTable        = $container->get(AgencyTable::class);
        
        return new AuthAdapter($aGlobalConfig, $agencyTable);
    }
}

