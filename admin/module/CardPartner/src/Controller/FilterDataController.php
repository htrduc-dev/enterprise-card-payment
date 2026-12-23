<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CardPartner\Model\CardPartnerTable;
use Laminas\View\Model\JsonModel;
use CardPartner\Model\CardPartnerStatementTable;

class FilterDataController extends AbstractActionController
{
    private $cpTable;
    private $cpStatementTable;
    
    public function __construct(CardPartnerTable $cpTable, CardPartnerStatementTable $cpStatementTable)
    {
        $this->cpTable              = $cpTable;
        $this->cpStatementTable     = $cpStatementTable;
    }
    
    public function searchPartnerV1Action()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        
        if ( !empty($sKeyword) ) {
            $aFilter = array(
                'keyword'           => $sKeyword,
            );
            
            $infoAccount = $this->CurrentAccount();
            $aPartner = $this->cpTable->searchPartnerV1($infoAccount, $aFilter);
            foreach ($aPartner as $item) {
                $aResult[] = [
                    'id' => $item['id'],
                    'name' => $item['customer_code'] .'. '. $item['contract_code_postpaid'] .'. '. $item['name']
                ];
            }
        }
        
        return new JsonModel($aResult);
    }
    
    public function optionStatementV1Action()
    {
        $aResult            = array();
        $iCardPartnerId     = (int)$this->params()->fromQuery('card_partner_id', 0);
        
        if ( $iCardPartnerId > 0 ) {
            $infoAccount = $this->CurrentAccount();
            $aFilter = array(
                'company_id'                => $infoAccount->company_id,
                'card_partner_id'           => $iCardPartnerId,
                'status'                    => 1
            );
            
            $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
            if ($iHeadquarter == 1) {
                $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
            } 
            else {
                $aFilter['province_id'] = $infoAccount->province_id;
            }
            
            $infoAccount = $this->CurrentAccount();
            $aData = $this->cpStatementTable->getOption($aFilter);
            foreach ($aData as $item) {
                $sName = '';
                if (!empty($item['deb_statement_tdate'])) {
                    $oDateTime = new \DateTime($item['deb_statement_tdate']);
                    $sName = 'Tháng '. $oDateTime->format('m-Y');
                }
                
                $aResult[] = [
                    'id'        => $item['id'],
                    'name'      => $sName
                ];
            }
        }
        
        return new JsonModel($aResult);
    }
    
    public function searchParentPartnerAction()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        
        if ( !empty($sKeyword) ) {
            $aFilter = array(
                'parent_id'         => 0,
                'keyword'           => $sKeyword,
            );
            
            $infoAccount = $this->CurrentAccount();
            $aPartner = $this->cpTable->searchPublish($infoAccount, $aFilter);
            foreach ($aPartner as $item) {
                $aResult[] = [
                    'id' => $item['id'],
                    'name' => $item['tax_code'] .'. '. $item['customer_code'] .'. '. $item['name']
                ];
            }
        }
        
        return new JsonModel($aResult);
    }
}

