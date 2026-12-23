<?php
namespace Application\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Setting\Model\AttachedFileTable;
use Application\Controller\ManageFileController;

class ManageFileControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $attachedFileTable      = $container->get(AttachedFileTable::class);
        
        return new ManageFileController($aGlobalConfig, $attachedFileTable);
    }
    
}

