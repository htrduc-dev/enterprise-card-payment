<?php
namespace Application\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Account\Model\FunctionsTable;
use Application\View\Helper\Breadcrumbs;

class BreadcrumbsFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $functionsTable = $container->get(FunctionsTable::class);
        
        return new Breadcrumbs($functionsTable);
    }
}

