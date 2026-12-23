<?php

namespace Base\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

// use Base\Model\ClientCardTable;
// use Base\Controller\ClientCardController;

use Base\Model\CardPartnerStatementTable;
use Card\Model\CardPayTransTable;
use Base\Model\StatementDateTable;

use Base\Controller\StatementController;

class StatementControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cpStatementTable   = $container->get(CardPartnerStatementTable::class);
        $cardPayTransTable  = $container->get(CardPayTransTable::class);
        $statementDateTable  = $container->get(StatementDateTable::class);

        return new StatementController($cpStatementTable, $cardPayTransTable, $statementDateTable);
    }
}
