<?php
namespace Invoice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Invoice\Model\InvoiceTable;
use Invoice\Controller\InvoiceController;

class InvoiceControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $invoiceTable           = $container->get(InvoiceTable::class);
       
        return new InvoiceController($invoiceTable);
    }
}

