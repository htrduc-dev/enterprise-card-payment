<?php

namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\CardPartnerReport;
use Report\Export\CardPartnerExport;
use Report\Model\CPStatementReport;
use Report\Model\CardPayTransReport;

class CardPartnerController extends AbstractActionController
{
    private $cardPartnerReport;
    private $cpStatementReport;
    private $cardPayTranReport;

    public function __construct(CardPartnerReport $cardPartnerReport, CPStatementReport $cpStatementReport, CardPayTransReport $cardPayTranReport)
    {
        $this->cardPartnerReport             = $cardPartnerReport;
        $this->cpStatementReport             = $cpStatementReport;
        $this->cardPayTranReport             = $cardPayTranReport;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => $this->params()->fromQuery('province_id'),
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id', 0),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
            'card_partner_group'    => $this->params()->fromQuery('card_partner_group', 0),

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
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->CommonFunction()->getInfoCardPartner($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();



        if ($aFilter['act'] == 2) {
            $aResult = $this->cardPartnerReport->getList($infoAccount, $aFilter);

            $aOption = array(
                'filter'                    => $aFilter,
                'optionProvince'            => $optionProvince,
                'optionStatus'              => $optionStatus,
                'optionCardPartner'         => $optionCardPartner
            );

            $CardPartnerExport = new CardPartnerExport();
            $CardPartnerExport->export($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerReport->getList($infoAccount, $aFilter);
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

    public function statementAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id', 0),
            'agency_id'                 => $this->params()->fromQuery('agency_id', 0),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'year_statement'            => $this->params()->fromQuery('year_statement'),
            'date_range'                => $this->params()->fromQuery('date_range'),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );

        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
            
            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => 0,
                'is_sale'           => 1,
            );
            $optionAgency           = $this->CommonOption()->optionAgency($aFilterOption);
        } 
        else {
            $aFilter['province_id'] = $infoAccount->province_id;
            
            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'is_sale'           => 1,
            );
            $optionAgency           = $this->CommonOption()->optionAgency($aFilterOption);
        }

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionProvince   = $this->CommonOption()->optionProvince();
        $optionDiscount  = $this->SettingOption()->optionDiscount($aFilterOption);

        if ($aFilter['act'] == 2) {

            $aFilter['page_num'] = 1;
            $aFilter['page_size'] = 15000;
            $aResult = $this->cpStatementReport->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionDiscount'        => $optionDiscount,
            );

            $oCardTransExport = new CardPartnerExport();
            $oCardTransExport->statement($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $aFilter['page_num']    = (int)$this->params()->fromQuery('page', 1);
        $aFilter['page_size']   = $iLimit;

        $oPaginator = $this->cpStatementReport->getList($infoAccount, $aFilter);

        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = isset($_GET['select_partner_name']) ? trim($_GET['select_partner_name']) : '';
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }
        
        /*
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        */
        
        
        $aDownloadFile = [];
        if ( isset($oPaginator[0])  ) {
            $infoFirstData = $oPaginator[0];
            
            $sZipFile       = '';
            $sRequestUri    = '';
            if ( !empty($infoFirstData['statement_date']) ) {
                $oStatementDateTime = new \DateTime($infoFirstData['statement_date']);
                $sZipFile = '/data-file/sao-ke';
                $sZipFile = $sZipFile .'/'. (int)$oStatementDateTime->format('Y');
                $sZipFile = $sZipFile .'/'. (int)$oStatementDateTime->format('m');
                
                $sFolderAgency = $oStatementDateTime->format('Ymd');
               
                if ((int)$aFilter['agency_id'] > 0 && $infoAccount->super_admin == 1) {
                    $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
                    $oAgencyDateTime = new \Datetime($infoAgency->create_date);
                    $iAgencyCreatedAt = $oAgencyDateTime->getTimestamp();
                    $sFolderAgency = $sFolderAgency . $infoAgency->id . $iAgencyCreatedAt .'.zip';
                    $sRequestUri = '?statement_id='. $infoFirstData['card_partner_statement_id'];
                    $sRequestUri = $sRequestUri . '&agency_id='. $infoAgency->id;
                }
                else {
                    $oAgencyDateTime = new \Datetime($infoAccount->create_date);
                    $iAgencyCreatedAt = $oAgencyDateTime->getTimestamp();
                    $sFolderAgency = $sFolderAgency . $infoAccount->id . $iAgencyCreatedAt .'.zip';
                    $sRequestUri = '?statement_id='. $infoFirstData['card_partner_statement_id'];
                }
                
                
                $sZipFile = $sZipFile .'/'. $sFolderAgency;
                $aDownloadFile['title'] = $oStatementDateTime->format('m.Y');
            }
            
            if ( !empty($sZipFile) && file_exists($_SERVER['DOCUMENT_ROOT'] . $sZipFile) ) {
                $aDownloadFile['file'] = '/report/download-statement'. $sRequestUri;
            }
        }
        
        $aStatementDate = $this->CardPartnerOption()->getListStatementDate($aFilterOption);
        $optionStatementYear = $this->CardPartnerOption()->optionStatementYear();

        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'optionDiscount'            => $optionDiscount,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
            'aDownloadFile'             => $aDownloadFile,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }

    public function exportDetailStatementAction()
    {
        $infoAccount    = $this->CurrentAccount();
        $iVer           = (int)$this->params()->fromQuery('ver', 0);
        $sToken         = $this->params()->fromQuery('token');
        $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $infoAccount);
        if (!$bolPermission) {
            return $this->redirect()->toUrl('/report/card-partner/statement');
            exit();
        }

        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $infoStatement = $this->cpStatementReport->getDataReport($id);


        $oDateTime = new \DateTime($infoStatement->deb_statement_tdate);
        $oDateTime->modify("-1 second");
        $sToDate = $oDateTime->format('Y-m-d H:i:s');

        $aFilter = array(
            'card_partner_id'           => $infoStatement['card_partner_id'],
            'from-date'                 => $infoStatement['deb_statement_fdate'],
            'to-date'                   => $sToDate,
            'act'                       => 2,
        );

        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        $aResult = $this->cardPayTranReport->getListDetailStatement($infoAccount, $aFilter);

        $aOption = array(
            'filter'                => $aFilter,
            'optionProvince'        => $optionProvince,
            'optionProvinceCode'    => $optionProvinceCode,
        );

        $oCardTransExport = new CardPartnerExport();
        $oCardTransExport->exportDetailStatement($aResult, $infoStatement, $aOption);
        exit();
    }
    
    public function exportDetailStatementAccountAction()
    {
        $infoAccount    = $this->CurrentAccount();
        $iVer           = (int)$this->params()->fromQuery('ver', 0);
        $sToken         = $this->params()->fromQuery('token');
        $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $infoAccount);
        if (!$bolPermission) {
            return $this->redirect()->toUrl('/report/card-partner/statement');
            exit();
        }
        
        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $infoStatement = $this->cpStatementReport->getDataReport($id);
        
        
        $oDateTime = new \DateTime($infoStatement->deb_statement_tdate);
        $oDateTime->modify("-1 second");
        $sToDate = $oDateTime->format('Y-m-d H:i:s');
        
        $aFilter = array(
            'card_partner_id'           => $infoStatement['card_partner_id'],
            'from-date'                 => $infoStatement['deb_statement_fdate'],
            'to-date'                   => $sToDate,
            'act'                       => 2,
        );
        
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        $aResult = $this->cardPayTranReport->getListDetailStatement($infoAccount, $aFilter);
        
        $aOption = array(
            'filter'                => $aFilter,
            'optionProvince'        => $optionProvince,
            'optionProvinceCode'    => $optionProvinceCode,
        );
        
        $oCardTransExport = new CardPartnerExport();
        $oCardTransExport->exportDetailStatementV2($aResult, $infoStatement, $aOption);
        exit();
    }

    public function totalAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'customer_name'         => $this->params()->fromQuery('customer_name'),
            'customer_code'         => $this->params()->fromQuery('customer_code'),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'year_statement'        => $this->params()->fromQuery('year_statement'),
            'date_range'            => $this->params()->fromQuery('date_range'),
            'from-datetime'         => $this->params()->fromQuery('from-datetime', date('d-m-Y 00:00:00')),
            'to-datetime'           => $this->params()->fromQuery('to-datetime', date('d-m-Y 23:59:59')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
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
        $optionStatementDate    = $this->CardPartnerOption()->optionStatementDate($aFilterOption);

        if ($aFilter['act'] == 2) {

            $aFilter['page_num'] = 1;
            $aFilter['page_size'] = 30000;
            $aResult = $this->cardPartnerReport->totalV1($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
            );

            $oCardTransExport = new CardPartnerExport();
            $oCardTransExport->total($aResult, $aOption);
            exit();
        }

        $iTotalRecord = 0;
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $aFilter['page_num'] = (int)$this->params()->fromQuery('page', 1);
        $aFilter['page_size'] = $iLimit;
        $oPaginator = $this->cardPartnerReport->totalV1($infoAccount, $aFilter);
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }

        $aStatementDate = $this->CardPartnerOption()->getListStatementDate($aFilterOption);
        $optionStatementYear = $this->CardPartnerOption()->optionStatementYear();
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'optionAgency'              => $optionAgency,
            'iTotalRecord'              => $iTotalRecord,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }

    public function totalHoAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'           => $this->params()->fromQuery('province_id', 0),
            'customer_name'         => $this->params()->fromQuery('customer_name'),
            'customer_code'         => $this->params()->fromQuery('customer_code'),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );

        $optionProvince = $this->CommonOption()->optionProvince();

        if ($aFilter['act'] == 2) {

            $aFilter['page_num'] = 1;
            $aFilter['page_size'] = 1000;
            $aResult = $this->cardPartnerReport->total($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
            );

            $oCardTransExport = new CardPartnerExport();
            $oCardTransExport->totalHo($aResult, $aOption);
            exit();
        }
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $aFilter['page_num'] = (int)$this->params()->fromQuery('page', 1);
        $aFilter['page_size'] = $iLimit;
        $iTotalRecord = $this->cardPartnerReport->getTotalHORecord($infoAccount, $aFilter);
        $oPaginator = $this->cardPartnerReport->total($infoAccount, $aFilter);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'oPaginator'        => $oPaginator,
            'optionProvince'    => $optionProvince,
            'iTotalRecord'      => $iTotalRecord,
        ]);
    }

    public function adjustAction()
    {
        /*
        $infoAccount = $this->CurrentAccount();
        if ( $infoAccount['username'] == 'htduc' ) {
            $this->cardPartnerReport->adjust();
            echo "Finish - OK";
        }
        else {
            echo "Finish - Fail";
        }
        exit();
        */
    }
}