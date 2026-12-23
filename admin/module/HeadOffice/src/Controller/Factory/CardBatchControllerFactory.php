<?php
namespace HeadOffice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use HeadOffice\Model\HOCardBatchTable;
use HeadOffice\Controller\CardBatchController;
use HeadOffice\Model\HOCardPartnerTable;
use HeadOffice\Model\HOCardInfoTable;

class CardBatchControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $hoCardBatchTable = $container->get(HOCardBatchTable::class);
        $hoCardPartnerTable = $container->get(HOCardPartnerTable::class);
        $hoCardInfoTable = $container->get(HOCardInfoTable::class);
        
        return new CardBatchController($hoCardBatchTable, $hoCardPartnerTable, $hoCardInfoTable);
    }
}

