<?php
namespace Setting\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Model\ImageTable;
use Setting\Controller\ImageController;

class ImageControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $imageTable             = $container->get(ImageTable::class);
        
        return new ImageController($aGlobalConfig, $imageTable);
    }
}

