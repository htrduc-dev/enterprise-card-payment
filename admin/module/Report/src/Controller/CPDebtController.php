<?php
namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\CardPartnerReport;
use Report\Model\CPStatementReport;
use Report\Export\CPDebtExport;

class CPDebtController extends AbstractActionController
{
    private $cpReport;
    private $cpStatementReport;
    
    public function __construct(CardPartnerReport $cpReport, CPStatementReport $cpStatementReport)
    {
        $this->cpReport                     = $cpReport;
        $this->cpStatementReport            = $cpStatementReport;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => $this->params()->fromQuery('province_id'),
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'card_partner_group'        => $this->params()->fromQuery('card_partner_group', 0),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->cpReport->getList($infoAccount, $aFilter);
            
            $aOption = array(
                'filter'                    => $aFilter,
                'optionProvince'            => $optionProvince,
                'optionStatus'              => $optionStatus,
                'optionCardPartner'         => $optionCardPartner
            );
            
            $oCPDebtExport = new CPDebtExport();
            $oCPDebtExport->export($aResult, $aOption);
            exit();
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cpReport->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'optionProvince'            => $optionProvince,
            'optionCardPartner'         => $optionCardPartner,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerGroup'        => $optionPartnerGroup,
            
        ]);
    }
    
    public function statementPeriodAction()
    {
        $oDateTime = new \DateTime();
        $oDateTime->modify('-3 month');
        $sDefaultFromDate = $oDateTime->format('d-m-Y');
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => $this->params()->fromQuery('province_id'),
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'card_partner_group'        => $this->params()->fromQuery('card_partner_group', 0),
            'from-date'                 => $this->params()->fromQuery('from-date', $sDefaultFromDate),
            'to-date'                   => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->cpStatementReport->getListV2($infoAccount, $aFilter);
            
            $aOption = array(
                'filter'                    => $aFilter,
            );
         
            $oCPDebtExport = new CPDebtExport();
            $oCPDebtExport->statementPeriod($aResult, $aOption);
            exit();
        }
         
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cpStatementReport->getListV2($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'optionProvince'            => $optionProvince,
            'optionCardPartner'         => $optionCardPartner,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerGroup'        => $optionPartnerGroup,
        ]);
    }
    
    public function detailAction()
    {
        $oDateTime = new \DateTime();
        $oDateTime->modify('-6 month');
        $sDefaultFromDate = $oDateTime->format('d-m-Y');
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'from-date'                 => $this->params()->fromQuery('from-date', $sDefaultFromDate),
            'to-date'                   => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );
        
        $aPaginator = $this->cpStatementReport->getListStatementPayment($infoAccount, $aFilter);
        
        if ($aFilter['act'] == 2) {
            $aOption = array(
                'filter'                    => $aFilter,
            );
            
            $oCPDebtExport = new CPDebtExport();
            $oCPDebtExport->detail($aPaginator, $aOption);
            exit();
        }
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'optionCardPartner'         => $optionCardPartner,
            'aPaginator'                => $aPaginator,
        ]);
    }
}

