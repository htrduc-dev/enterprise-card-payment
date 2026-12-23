<?php
namespace TaxiModule\Service\Factory;

use Psr\Container\ContainerInterface;
use TaxiModule\Service\QrGeneratorService;

class QrGeneratorServiceFactory
{
    
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        
        return new QrGeneratorService($aGlobalConfig);
    }
}

