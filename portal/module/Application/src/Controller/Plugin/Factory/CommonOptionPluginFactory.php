<?php
namespace Application\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Application\Model\ProvinceTable;
use Application\Controller\Plugin\CommonOptionPlugin;

class CommonOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $provinceTable = $container->get(ProvinceTable::class);
        
        return new CommonOptionPlugin($provinceTable);
    }
}

