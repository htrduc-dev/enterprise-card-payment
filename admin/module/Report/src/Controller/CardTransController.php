<?php

namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\CardPayTransReport;
use Report\Export\CardTransExport;
use Report\Model\CardRefundTransReport;
use Report\Model\CardPayOfflineReport;
use Application\MyLib\FormatDateMyLib;
use Report\Model\CardPartnerReport;

class CardTransController extends AbstractActionController
{
    private $cardPayTranReport;
    private $cardRefundTransReport;
    private $cardPayOfflineReport;
    private $cardPartnerReport;

    public function __construct(
        CardPayTransReport $cardPayTranReport, 
        CardRefundTransReport $cardRefundTransReport, 
        CardPayOfflineReport $cardPayOfflineReport,
        CardPartnerReport $cardPartnerReport
    )
    {
        //ini_set('display_errors', 1);
        
        $this->cardPayTranReport                = $cardPayTranReport;
        $this->cardRefundTransReport            = $cardRefundTransReport;
        $this->cardPayOfflineReport             = $cardPayOfflineReport;
        $this->cardPartnerReport                = $cardPartnerReport;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'amount'                => $this->params()->fromQuery('amount'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'   => $this->params()->fromQuery('select_partner_name'),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'status'                => $this->params()->fromQuery('status', -1),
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
        $optionStatus           = $this->CommonOption()->optionStatusCardTrans();
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        
        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffDay($aFilter['from-datetime'], $aFilter['to-datetime'], 'd-m-Y H:i:s');

        $aTotalResult = array();
        if ($aFilter['act'] == 2) {

            $aResult = $this->cardPayTranReport->getList($infoAccount, $aFilter, $aTotalResult);
            $aFilter['total_row'] = $aResult->count();
            
            if ( $aFilter['total_row'] > 0 && $aFilter['total_row'] < 5000 ) {
                $aOption = array(
                    'filter'                => $aFilter,
                    'optionProvince'        => $optionProvince,
                    'optionProvinceCode'    => $optionProvinceCode,
                    'optionStatus'          => $optionStatus,
                );
                
                $oCardTransExport = new CardTransExport();
                $oCardTransExport->export($aResult, $aOption);
                exit();
            }
            else {
                $aFilter['act'] = 1;
            }
                        
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTranReport->getList($infoAccount, $aFilter, $aTotalResult);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }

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
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'aTotalResult'              => $aTotalResult,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionProvinceCode'        => $optionProvinceCode,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }
    
    
    public function detailByPartnerAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'   => $this->params()->fromQuery('select_partner_name'),
            'from-datetime'         => $this->params()->fromQuery('from-datetime', date('01-m-Y 00:00:00')),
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
        $optionStatus           = $this->CommonOption()->optionStatusCardTrans();
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        
        
        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffDay($aFilter['from-datetime'], $aFilter['to-datetime'], 'd-m-Y H:i:s');
        
        $aTotalResult = array();
        if ( $aFilter['act'] == 2 ) {
            
            $aResult = $this->cardPayTranReport->detailByPartner($infoAccount, $aFilter, $aTotalResult);
            $aFilter['total_row'] = $aResult->count();
            
            if ( $aFilter['total_row'] > 0 && $aFilter['total_row'] < 5000 ) {
                $aOption = array(
                    'filter'                => $aFilter,
                    'optionProvince'        => $optionProvince,
                    'optionProvinceCode'    => $optionProvinceCode,
                    'optionStatus'          => $optionStatus,
                );
                
                $infoPartner = $this->cardPartnerReport->getDataView([
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'card_partner_id'   => (int)$aFilter['card_partner_id']
                ]);
                
                $oCardTransExport = new CardTransExport();
                $oCardTransExport->detailByPartner($aResult, $infoPartner, $aOption);
                exit();
            }
            else {
                $aFilter['act'] = 1;
            }
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardPayTranReport->detailByPartner($infoAccount, $aFilter, $aTotalResult);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'aTotalResult'              => $aTotalResult,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionProvinceCode'        => $optionProvinceCode,
            'optionCardPartner'         => $optionCardPartner,
        ]);
    }

    public function detailDebtAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_phone'          => $this->params()->fromQuery('driver_phone'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'taxi_serial'           => $this->params()->fromQuery('taxi_serial'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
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
        $optionStatus           = $this->CommonOption()->optionStatusCardTrans();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();

        

        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffDay($aFilter['from-datetime'], $aFilter['to-datetime'], 'd-m-Y H:i:s');
        
        $iTotalRow = 0;
        if ($aFilter['act'] == 2) {

            $aResult = $this->cardPayTranReport->getListDebtV1($infoAccount, $aFilter, $iTotalRow);
            $aFilter['total_row'] = count($aResult);
            
            if ( $aFilter['total_row'] > 0 && $aFilter['total_row'] < 5000 ) {
                $aOption = array(
                    'filter'                    => $aFilter,
                    'optionProvince'            => $optionProvince,
                    'optionStatus'              => $optionStatus,
                    'optionProvinceCode'        => $optionProvinceCode,
                    'province_id'               => $infoAccount->province_id,
                );
                
                $oCardTransExport = new CardTransExport();
                $oCardTransExport->detailDebt($aResult, $aOption);
                exit();
            }
            else {
                $aFilter['act'] = 1;
            }
        }
        
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $aFilter['page_num']    = (int)$this->params()->fromQuery('page', 1);
        $aFilter['page_size']   = $iLimit;

        $oPaginator = $this->cardPayTranReport->getListDebtV1($infoAccount, $aFilter, $iTotalRow);

        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = isset($_GET['select_partner_name']) ? trim($_GET['select_partner_name']) : '';
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }

        $aStatementDate = $this->CardPartnerOption()->getListStatementDate($aFilterOption);
        $optionStatementYear = $this->CardPartnerOption()->optionStatementYear();
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iTotalRow'                 => $iTotalRow,
            'oPaginator'                => $oPaginator,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionCardPartner'         => $optionCardPartner,
            'optionProvinceCode'        => $optionProvinceCode,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }

    public function detailPartnerAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'amount'                => $this->params()->fromQuery('amount'),
            'card_partner_group'    => $this->params()->fromQuery('card_partner_group', 0),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'status'                => $this->params()->fromQuery('status', -1),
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
        $optionStatus           = $this->CommonOption()->optionStatusCardTrans();
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();


        $aTotalResult = array();
        if ($aFilter['act'] == 2) {

            $aResult = $this->cardPayTranReport->detailPartner($infoAccount, $aFilter, $aTotalResult);
            $aOption = array(
                'filter'                    => $aFilter,
                'optionProvince'            => $optionProvince,
                'optionStatus'              => $optionStatus,
                'optionProvinceCode'        => $optionProvinceCode,
            );

            $oCardTransExport = new CardTransExport();
            $oCardTransExport->detailPartner($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTranReport->detailPartner($infoAccount, $aFilter, $aTotalResult);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = isset($_GET['select_partner_name']) ? trim($_GET['select_partner_name']) : '';
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }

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
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'aTotalResult'              => $aTotalResult,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
            'optionAgency'              => $optionAgency,
            'optionProvinceCode'        => $optionProvinceCode,
            'optionPartnerGroup'        => $optionPartnerGroup,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }

    public function totalCardPostpaidAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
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

        if ($aFilter['act'] == 2) {

            $aFilter['page_num'] = 1;
            $aFilter['page_size'] = 100;
            $aResult = $this->cardPayTranReport->totalCardPostpaid($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
            );

            $oCardTransExport = new CardTransExport();
            $oCardTransExport->totalCardPostpaid($aResult, $aOption);
            exit();
        }

        $aFilter['page_num'] = (int)$this->params()->fromQuery('page', 1);
        $aFilter['page_size'] = 100;
        $oPaginator = $this->cardPayTranReport->totalCardPostpaid($infoAccount, $aFilter);

        $aStatementDate = $this->CardPartnerOption()->getListStatementDate($aFilterOption);
        $optionStatementYear = $this->CardPartnerOption()->optionStatementYear();
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }
    
    public function provinceAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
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
        
        if ($aFilter['act'] == 2) {
            
            $aResult = $this->cardPayTranReport->province($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
            );
            
            $oCardTransExport = new CardTransExport();
            $oCardTransExport->province($aResult, $aOption);
            exit();
        }
        
        $oPaginator = $this->cardPayTranReport->province($infoAccount, $aFilter);
        
        $aStatementDate = $this->CardPartnerOption()->getListStatementDate($aFilterOption);
        $optionStatementYear = $this->CardPartnerOption()->optionStatementYear();
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'aStatementDate'            => $aStatementDate,
            'optionStatementYear'       => $optionStatementYear,
        ]);
    }
    
    public function offlineAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'amount'                => $this->params()->fromQuery('amount'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'status'                => $this->params()->fromQuery('status', -1),
            'from-date'             => $this->params()->fromQuery('from-date', date('d-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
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
        $optionStatus           = $this->CommonOption()->optionStatusOffline();
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        
        $aTotalResult = array();
        if ($aFilter['act'] == 2) {
            
            $aResult = $this->cardPayOfflineReport->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
                'optionProvinceCode'    => $optionProvinceCode,
                'optionStatus'          => $optionStatus,
            );
            
            $oCardTransExport = new CardTransExport();
            $oCardTransExport->exportOffline($aResult, $aOption);
            exit();
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardPayOfflineReport->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = isset($_GET['select_partner_name']) ? trim($_GET['select_partner_name']) : '';
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'aTotalResult'              => $aTotalResult,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionProvinceCode'        => $optionProvinceCode,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
        ]);
    }
    
    public function refundAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'amount'                => $this->params()->fromQuery('amount'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'status'                => $this->params()->fromQuery('status', -1),
            'from-date'             => $this->params()->fromQuery('from-date', date('d-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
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
        $optionStatus           = $this->CommonOption()->optionStatusRefund();
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        
        $aTotalResult = array();
        if ($aFilter['act'] == 2) {
            
            $aResult = $this->cardRefundTransReport->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
                'optionProvinceCode'    => $optionProvinceCode,
                'optionStatus'          => $optionStatus,
            );
            
            $oCardTransExport = new CardTransExport();
            $oCardTransExport->exportRefund($aResult, $aOption);
            exit();
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardRefundTransReport->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = isset($_GET['select_partner_name']) ? trim($_GET['select_partner_name']) : '';
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'aTotalResult'              => $aTotalResult,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionProvinceCode'        => $optionProvinceCode,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
        ]);
    }
}