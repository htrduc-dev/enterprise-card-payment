<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCardPartnerTable;
use HeadOffice\Controller\CardPartnerContractController;
use HeadOffice\Model\HOCardPartnerContractTable;
use CardPartner\Model\CardPartnerFileTable;
use CardPartner\Model\CPActionLogTable;
use HeadOffice\Model\HOCardInfoTable;


class CardPartnerContractControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $hoCardPartnerTable     = $container->get(HOCardPartnerTable::class);
        $hoCPContractTable      = $container->get(HOCardPartnerContractTable::class);
        $hoCardInfoTable        = $container->get(HOCardInfoTable::class);
        $cpFileTable            = $container->get(CardPartnerFileTable::class);
        $cpActionLogTable       = $container->get(CPActionLogTable::class);
        
        return new CardPartnerContractController($aGlobalConfig, $hoCardPartnerTable, $hoCPContractTable, $hoCardInfoTable, $cpFileTable, $cpActionLogTable);
    }
}

