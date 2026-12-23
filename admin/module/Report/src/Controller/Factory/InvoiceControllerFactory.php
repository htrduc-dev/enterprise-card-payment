<?php
namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CPStatementReport;
use Report\Controller\InvoiceController;

class InvoiceControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpStatementReport = $container->get(CPStatementReport::class);
        
        return new InvoiceController($cpStatementReport);
    }
}

