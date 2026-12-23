<?php
namespace CardPartner\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Controller\Plugin\CardPartnerOptionPlugin;
use CardPartner\Model\StatementDateTable;

class CardPartnerOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $cardPartnerTable = $container->get(CardPartnerTable::class);
        $statementDateTable = $container->get(StatementDateTable::class);
        
        return new CardPartnerOptionPlugin($cardPartnerTable, $statementDateTable);
    }
}

