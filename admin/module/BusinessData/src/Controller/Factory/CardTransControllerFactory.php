<?php
namespace BusinessData\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use BusinessData\Model\CardPayTransBusDat;
use BusinessData\Controller\CardTransController;

class CardTransControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPayTransBusDat = $container->get(CardPayTransBusDat::class);
        
        return new CardTransController($cardPayTransBusDat);
    }
}

