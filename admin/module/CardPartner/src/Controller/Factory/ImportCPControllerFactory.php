<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Application\Model\ImportFileTable;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Controller\ImportCPController;
use CardPartner\Model\ImportCPDetailTable;

class ImportCPControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpTable                = $container->get(CardPartnerTable::class);
        $importFileTable        = $container->get(ImportFileTable::class);
        $importDetailTable      = $container->get(ImportCPDetailTable::class);
        
        return new ImportCPController($cpTable, $importFileTable, $importDetailTable);
    }
}

