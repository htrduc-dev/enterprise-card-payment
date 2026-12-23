<?php
namespace Card\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Card\Model\CardBatchTable;
use Card\Controller\Plugin\CardOptionPlugin;

class CardOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $cardBatchTable = $container->get(CardBatchTable::class);
        
        return new CardOptionPlugin($cardBatchTable);
    }
}

