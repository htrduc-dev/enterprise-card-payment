<?php
namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Account\Model\AgencyTable;
use Laminas\View\Model\JsonModel;

class FilterDataController extends AbstractActionController
{
    private $agencyTable;
    
    public function __construct(AgencyTable $agencyTable)
    {
        $this->agencyTable = $agencyTable;
    }
    
    public function searchAgencyBraAction()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        
        if ( !empty($sKeyword) ) {
            $aFilter = array(
                'keyword'           => $sKeyword,
            );
            
            $infoAccount = $this->CurrentAccount();
            $aResult = $this->agencyTable->searchSelectBra($infoAccount, $aFilter);
        }
        
        return new JsonModel($aResult);
    }
    
    public function searchAgencyComAction()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        
        if ( !empty($sKeyword) ) {
            $aFilter = array(
                'keyword'           => trim($sKeyword),
            );
            
            $infoAccount = $this->CurrentAccount();
            $aResult = $this->agencyTable->searchSelectCom($infoAccount, $aFilter);
        }
        
        return new JsonModel($aResult);
    }
}

