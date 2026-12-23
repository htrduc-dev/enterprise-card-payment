<?php
namespace Application\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Application\Model\ProvinceTable;
use Application\View\Helper\ProvinceView;
use Laminas\Authentication\AuthenticationService;

class ProvinceViewFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $provinceTable = $container->get(ProvinceTable::class);
        $authService = $container->get(AuthenticationService::class);
        
        return new ProvinceView($provinceTable, $authService);
    }
}

