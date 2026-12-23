<?php
namespace Application\Controller\Plugin\Factory;

use Application\Model\ProvinceTable;
use Interop\Container\ContainerInterface;
use Application\Controller\Plugin\CommonFunction;

class CommonFunctionFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $provinceTable = $container->get(ProvinceTable::class);

        return new CommonFunction($provinceTable);
    }
}

