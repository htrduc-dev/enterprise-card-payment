<?php

namespace Application\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Application\View\Helper\CommonView;

class CommonViewFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $aGlobalConfig          = $container->get('config');

        return new CommonView($aGlobalConfig);
    }
}
