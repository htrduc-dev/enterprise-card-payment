<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CPReqUpdTable;
use CardPartner\Controller\RequestUpdateController;

class RequestUpdateControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aGlobalConfig          = $container->get('config');
        $cardPartnerTable       = $container->get(CardPartnerTable::class);
        $cpRequestUpdateTable   = $container->get(CPReqUpdTable::class);
        
        return new RequestUpdateController($aGlobalConfig, $cardPartnerTable, $cpRequestUpdateTable);
    }
}

