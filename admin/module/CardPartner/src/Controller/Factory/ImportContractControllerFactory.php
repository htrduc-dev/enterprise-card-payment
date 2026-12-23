<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Application\Model\ImportFileTable;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerContractTable;
use CardPartner\Controller\ImportContractController;
use CardPartner\Model\ImportContractDetailTable;

class ImportContractControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $importFileTable        = $container->get(ImportFileTable::class);
        $cpTable                = $container->get(CardPartnerTable::class);
        $cpContractTable        = $container->get(CardPartnerContractTable::class);
        $importDetailTable      = $container->get(ImportContractDetailTable::class);
        
        return new ImportContractController($importFileTable, $cpTable, $cpContractTable, $importDetailTable);
    }
}

