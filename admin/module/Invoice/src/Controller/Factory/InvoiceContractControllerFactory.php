<?php
namespace Invoice\Controller\Factory;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use CardPartner\Model\CardPartnerContractTable;
use Invoice\Controller\InvoiceContractController;
use Setting\Model\CompanyConfigTable;

class InvoiceContractControllerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $companyConfigTable             = $container->get(CompanyConfigTable::class);
        $cpContractTable                = $container->get(CardPartnerContractTable::class);
        
        return new InvoiceContractController($companyConfigTable, $cpContractTable);
    }
}

