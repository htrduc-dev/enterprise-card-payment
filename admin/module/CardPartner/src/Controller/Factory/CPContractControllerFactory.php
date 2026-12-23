<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerContractTable;
use CardPartner\Controller\CPContractController;
use Setting\Model\DiscountDetailTable;
use CardPartner\Model\LogChangeSaleCodeTable;

class CPContractControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig              = $container->get('config');
        $cardPartnerTable           = $container->get(CardPartnerTable::class);
        $cpContractTable            = $container->get(CardPartnerContractTable::class);
        $discountDetailTable        = $container->get(DiscountDetailTable::class);
        $logChangeSaleCodeTable     = $container->get(LogChangeSaleCodeTable::class);
        
        return new CPContractController($aGlobalConfig, $cardPartnerTable, $cpContractTable, $discountDetailTable, $logChangeSaleCodeTable);
    }
}

