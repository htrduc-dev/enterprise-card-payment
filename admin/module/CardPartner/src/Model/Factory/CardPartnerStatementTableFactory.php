<?php
namespace CardPartner\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use CardPartner\Model\CardPartnerStatementTable;

class CardPartnerStatementTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_partner_statement', $dbAdapter);
        return new CardPartnerStatementTable($tableGateway);
    }
}

