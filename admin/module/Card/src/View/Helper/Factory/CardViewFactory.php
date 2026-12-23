<?php
namespace Card\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Card\Service\CardManager;
use Card\View\Helper\CardView;
use Card\Model\CardInfoTable;

class CardViewFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $aGlobalConfig          = $container->get('config');
        $cardManager            = $container->get(CardManager::class);
        $cardInfoTable          = $container->get(CardInfoTable::class);
        
        return new CardView($aGlobalConfig, $cardManager, $cardInfoTable);
    }
}

