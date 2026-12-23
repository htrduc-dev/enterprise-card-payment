<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCardPayTransTable;
use HeadOffice\Controller\CardTransController;
use HeadOffice\Model\HOCardPartnerTable;

class CardTransControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoCardPayTransTable = $container->get(HOCardPayTransTable::class);
        $hoCardPartnerTable = $container->get(HOCardPartnerTable::class);
  
        return new CardTransController($hoCardPayTransTable, $hoCardPartnerTable);
    }
}

