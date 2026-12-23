<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerStatementTable;
use Card\Model\CardPayTransTable;
use CardPartner\Export\StatementExport;

class StatementController extends AbstractActionController
{
    private $cardPartnerTable;
    private $cpStatementTable;
    private $cardPayTransTable;

    public function __construct(CardPartnerTable $cardPartnerTable, CardPartnerStatementTable $cpStatementTable, CardPayTransTable $cardPayTransTable)
    {
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->cpStatementTable     = $cpStatementTable;
        $this->cardPayTransTable    = $cardPayTransTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id'),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'agency_id'                 => $this->params()->fromQuery('agency_id'),
            'date_range'                => $this->params()->fromQuery('date_range', ''),
            'status'                    => 0,
            'page_type'                 => 'statement',
        );

        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpStatementTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);

        $optionStatementDate    = $this->CardPartnerOption()->optionStatementDate($aFilterOption);
        $optionProvince         = $this->CommonOption()->optionProvince();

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

        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionCardPartner'         => $optionCardPartner,
            'optionStatementDate'       => $optionStatementDate,
            'optionAgency'              => $optionAgency,
            'optionProvince'            => $optionProvince,
        ]);
    }

    public function listAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id'),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'agency_id'                 => $this->params()->fromQuery('agency_id'),
            'invoice_range'             => $this->params()->fromQuery('invoice_range'),
            'amount_range'              => $this->params()->fromQuery('amount_range'),
            'status'                    => $this->params()->fromQuery('status', -1),
        );

        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpStatementTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);

        $optionStatus       = $this->CommonOption()->optionStatusStatment();
        $optionProvince     = $this->CommonOption()->optionProvince();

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
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionStatus'              => $optionStatus,
            'infoAccount'               => $infoAccount,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
            'optionProvince'            => $optionProvince,
        ]);
    }

    public function exportTransAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id'),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'act'                       => 2,
        );

        $optionProvince = $this->CommonOption()->optionProvince();
        $aResult = $this->cardPayTransTable->getListStatement($infoAccount, $aFilter);

        $aOption = array(
            'filter'                => $aFilter,
            'optionProvince'        => $optionProvince,
        );

        $oCardTransExport = new StatementExport();
        $oCardTransExport->exportTrans($aResult, $aOption);
        exit();
    }

    protected function optionLocalStatement($iCardPartnerId)
    {
        $aResult            = array();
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
                
                $aResult[$item['id']] = $sName;
            }
        }
        
        return $aResult;
    }
    
}