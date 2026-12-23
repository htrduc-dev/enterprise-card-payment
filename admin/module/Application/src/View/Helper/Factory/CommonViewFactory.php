<?php
namespace Application\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Application\View\Helper\CommonView;
use Setting\Model\AttachedFileTable;
use Account\Model\RoleFunctionTable;

class CommonViewFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $aGlobalConfig          = $container->get('config');
        $attachedFileTable      = $container->get(AttachedFileTable::class);
        $roleFunctionTable      = $container->get(RoleFunctionTable::class);
        
        return new CommonView($aGlobalConfig, $attachedFileTable, $roleFunctionTable);
    }
}

