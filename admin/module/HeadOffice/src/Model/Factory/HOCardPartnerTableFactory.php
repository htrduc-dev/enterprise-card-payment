<?php
namespace HeadOffice\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use HeadOffice\Model\HOCardPartnerTable;

class HOCardPartnerTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_partner', $dbAdapter);
        return new HOCardPartnerTable($tableGateway);
    }
}

