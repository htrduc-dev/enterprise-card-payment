<?php
namespace LookupInfo\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Service\CardManager;
use LookupInfo\Controller\CardInfoController;
use LookupInfo\Model\CardPayTransLookup;
use LookupInfo\Controller\CardTransController;
use CardPartner\Model\CardPartnerTable;

class CardTransControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPayTransLookup = $container->get(CardPayTransLookup::class);
        $cardPartnerTable = $container->get(CardPartnerTable::class);
        
        return new CardTransController($cardPayTransLookup, $cardPartnerTable);
    }
}

