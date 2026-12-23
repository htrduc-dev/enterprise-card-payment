<?php
namespace CardPartner\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use CardPartner\Model\ImportContractDetailTable;


class ImportContractDetailTableFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('import_contract_detail', $dbAdapter);
        return new ImportContractDetailTable($tableGateway);
    }
}

