<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCardInfoTable;
use HeadOffice\Model\HOCardBatchTable;
use HeadOffice\Model\HOCardPartnerTable;
use HeadOffice\Controller\CardPostpaidController;

class CardPostpaidControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoCardInfoTable = $container->get(HOCardInfoTable::class);
        $hoCardBatchTable = $container->get(HOCardBatchTable::class);
        $hoCardPartnerTable = $container->get(HOCardPartnerTable::class);
        
        return new CardPostpaidController($hoCardInfoTable, $hoCardBatchTable, $hoCardPartnerTable);
    }
}

