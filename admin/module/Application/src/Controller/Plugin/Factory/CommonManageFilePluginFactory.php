<?php
namespace Application\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Setting\Model\AttachedFileTable;
use Application\Controller\Plugin\CommonManageFilePlugin;

class CommonManageFilePluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $aGlobalConfig          = $container->get('config');
        $attachedFileTable      = $container->get(AttachedFileTable::class);
        
        return new CommonManageFilePlugin($aGlobalConfig, $attachedFileTable);
    }
}

