<?php
namespace BusinessData\Model\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Laminas\Db\TableGateway\TableGateway;
use BusinessData\Model\CardPayTransBusDat;

class CardPayTransBusDatFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $dbAdapter = $container->get('Application\Db\MainAdapter');
        $tableGateway = new TableGateway('card_pay_trans', $dbAdapter);
        return new CardPayTransBusDat($tableGateway);
    }
}

