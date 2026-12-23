<?php
namespace Report\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Report\Model\CardInfoReport;
use Report\Controller\CardInfoController;


class CardInfoControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoReport = $container->get(CardInfoReport::class);
        
        return new CardInfoController($cardInfoReport);
    }
}

