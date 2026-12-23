<?php
namespace CardPartner\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Controller\EnterpriseController;

class EnterpriseControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPartnerTable = $container->get(CardPartnerTable::class);
        return new EnterpriseController($cardPartnerTable);
    }
}

