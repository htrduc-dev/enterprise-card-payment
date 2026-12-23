<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Controller\CPCommonController;
use CardPartner\Model\CardPartnerContractTable;
use CardPartner\Model\CardPartnerFileTable;

class CPCommonControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $cardPartnerTable       = $container->get(CardPartnerTable::class);
        $cpContractTable        = $container->get(CardPartnerContractTable::class);
        $cpFileTable            = $container->get(CardPartnerFileTable::class);
        
        return new CPCommonController($aGlobalConfig, $cardPartnerTable, $cpContractTable, $cpFileTable);
    }
}

