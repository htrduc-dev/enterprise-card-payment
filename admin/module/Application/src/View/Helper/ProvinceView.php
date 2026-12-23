<?php
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Application\Model\ProvinceTable;
use Laminas\Session\Container;
use Laminas\Authentication\AuthenticationService;

class ProvinceView extends AbstractHelper
{
    private $provinceTable;
    private $authService;
    
    public function __construct(ProvinceTable $provinceTable, AuthenticationService $authService)
    {
        $this->provinceTable = $provinceTable;
        $this->authService = $authService;
    }
    
    public function __invoke()
    {
        if ( $this->authService->hasIdentity() ) {
            
            $oGlobalAccount = new Container('globalAccount');
            $aFilter['company_id'] = $oGlobalAccount->company_id;
            $aFilter['agency_id'] = $oGlobalAccount->agency_id;
            $aFilter['super_admin'] = $oGlobalAccount->super_admin;
            
            /*
            echo "<pre>";
            print_r($aFilter);
            echo "</pre>";
            exit();
            */
            
            $aResult = [];
            $aProvince = $this->provinceTable->getListByAgency($aFilter);
            foreach ( $aProvince as $item ) {
                $aResult[$item->id] = $item->name;
            }
            
            return $aResult;
        }
        
        return null;
    }
}

