<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCPReqUpdTable;
use HeadOffice\Controller\CPRequestUpdateController;

class CPRequestUpdateControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoCPReqUpdTable = $container->get(HOCPReqUpdTable::class);
        
        return new CPRequestUpdateController($hoCPReqUpdTable);
    }
}

