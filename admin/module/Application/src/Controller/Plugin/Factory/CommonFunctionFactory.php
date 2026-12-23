<?php
namespace Application\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Application\Model\ProvinceTable;
use Application\Controller\Plugin\CommonFunction;
use CardPartner\Model\CardPartnerTable;
use Account\Model\AgencyTable;
use Setting\Model\CompanyConfigTable;

class CommonFunctionFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $provinceTable      = $container->get(ProvinceTable::class);
        $cardPartnerTable   = $container->get(CardPartnerTable::class);
        $agencyTable        = $container->get(AgencyTable::class);
        $companyConfigTable = $container->get(CompanyConfigTable::class);
        
        return new CommonFunction($provinceTable, $cardPartnerTable, $agencyTable, $companyConfigTable);
    }
}

