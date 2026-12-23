<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\ContractReqUpdTable;
use CardPartner\Controller\ContractReqUpdController;
use CardPartner\Model\CardPartnerContractTable;
use Setting\Model\AttachedFileTable;

class ContractReqUpdControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $contractReqUpdTable            = $container->get(ContractReqUpdTable::class);
        $cpContractTable                = $container->get(CardPartnerContractTable::class);
        $attachedFileTable              = $container->get(AttachedFileTable::class);
        
        return new ContractReqUpdController($contractReqUpdTable, $cpContractTable, $attachedFileTable);
    }
}

