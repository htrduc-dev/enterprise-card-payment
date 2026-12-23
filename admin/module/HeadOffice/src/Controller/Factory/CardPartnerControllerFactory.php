<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCardPartnerTable;
use HeadOffice\Controller\CardPartnerController;
use HeadOffice\Model\HOCardPartnerContractTable;
use HeadOffice\Model\HOCPReqUpdTable;
use Account\Model\AgencyTable;
use Setting\Model\AttachedFileTable;

class CardPartnerControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $hoCardPartnerTable     = $container->get(HOCardPartnerTable::class);
        $hoCPContractTable      = $container->get(HOCardPartnerContractTable::class);
        $hoCPReqUpdTable        = $container->get(HOCPReqUpdTable::class);
        $agencyTable            = $container->get(AgencyTable::class);
        $attachedFileTable      = $container->get(AttachedFileTable::class);
        
        return new CardPartnerController($aGlobalConfig, $hoCardPartnerTable, $hoCPContractTable, $hoCPReqUpdTable, $agencyTable, $attachedFileTable);
    }
}

