<?php
namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Model\CompanyConfigTable;
use Setting\Controller\CompanyConfigController;

class CompanyConfigControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $companyConfigTable     = $container->get(CompanyConfigTable::class);
        
        return new CompanyConfigController($aGlobalConfig, $companyConfigTable);
    }
}

