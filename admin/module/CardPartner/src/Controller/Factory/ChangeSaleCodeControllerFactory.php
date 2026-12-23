<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\LogChangeSaleCodeTable;
use CardPartner\Controller\ChangeSaleCodeController;
use CardPartner\Model\CardPartnerContractTable;

class ChangeSaleCodeControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        
        $cpContractTable            = $container->get(CardPartnerContractTable::class);
        $logChangeSaleCodeTable     = $container->get(LogChangeSaleCodeTable::class);
        
        return new ChangeSaleCodeController($cpContractTable, $logChangeSaleCodeTable);
    }
}

