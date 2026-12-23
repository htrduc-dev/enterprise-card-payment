<?php
namespace Card\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardInfoTable;
use Card\Model\CardBatchTable;
use Card\Controller\PostpaidBatchController;
use CardPartner\Model\CardPartnerTable;

class PostpaidBatchControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardInfoTable = $container->get(CardInfoTable::class);
        $cardBatchTable = $container->get(CardBatchTable::class);
        $cardPartnerTable = $container->get(CardPartnerTable::class);
        
        return new PostpaidBatchController($cardInfoTable, $cardBatchTable, $cardPartnerTable);
    }
}

