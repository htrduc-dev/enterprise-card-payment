<?php
namespace HeadOffice\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use HeadOffice\Model\HOCardBatchTable;

class HOCardBatchTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_batch', $dbAdapter);
        return new HOCardBatchTable($tableGateway);
    }
}

