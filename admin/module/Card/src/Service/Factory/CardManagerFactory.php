<?php
namespace Card\Service\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use Card\Model\CardPrefixTable;
use Card\Service\CardManager;
use Application\Model\CompanyTable;

class CardManagerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $cardPrefixTable = $container->get(CardPrefixTable::class);
        $companyTable = $container->get(CompanyTable::class);
        
        return new CardManager($cardPrefixTable, $companyTable);
    }
}

