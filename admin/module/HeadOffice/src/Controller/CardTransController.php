<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use HeadOffice\Model\HOCardPayTransTable;
use Laminas\View\Model\ViewModel;
use HeadOffice\Export\CardTransExport;
use HeadOffice\Model\HOCardPartnerTable;
use Application\MyLib\FormatDateMyLib;

class CardTransController extends AbstractActionController
{
    private $hoCardPayTransTable;
    private $hoCardPartnerTable;

    public function __construct(HOCardPayTransTable $hoCardPayTransTable, HOCardPartnerTable $hoCardPartnerTable)
    {
        $this->hoCardPayTransTable             = $hoCardPayTransTable;
        $this->hoCardPartnerTable              = $hoCardPartnerTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'request_id'            => $this->params()->fromQuery('request_id'),
            'amount'                => $this->params()->fromQuery('amount'),
            'ref_no'                => $this->params()->fromQuery('ref_no'),
            'status'                => (int)$this->params()->fromQuery('status', -1),
            'payment_type'          => (int)$this->params()->fromQuery('payment_type', 0),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'   => $this->params()->fromQuery('select_partner_name', ''),
            'card_province_id'      => $this->params()->fromQuery('card_province_id'),
            'driver_province_id'    => $this->params()->fromQuery('driver_province_id'),
            'trans_type'            => (int)$this->params()->fromQuery('trans_type', 0),
            'from-date'             => $this->params()->fromQuery('from-date', date('d-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );
        
        $bSearchData        = false;
        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffMonth($aFilter['from-date'], $aFilter['to-date']);
        //$iLimitRangeDate    = $oFormatDateMyLib->diffMonth($aFilter['from-date'], $aFilter['to-date']);
        

        $optionProvince             = $this->CommonOption()->optionProvince();
        $optionStatusCardTrans      = $this->CommonOption()->optionStatusCardTrans();
        $optionPaymentType          = $this->CommonOption()->paymentType();
        $optionTransType            = $this->CommonOption()->optionTransType();

        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = $aFilter['select_partner_name'];
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }

        
        if ($aFilter['act'] == 2) {
            
            $aResult = $this->hoCardPayTransTable->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
                'optionStatus'          => $optionStatus,
            );
            
            $oCardTransExport = new CardTransExport();
            $oCardTransExport->export($aResult, $aOption);
            exit();
        }
        
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->hoCardPayTransTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
            
        return new ViewModel([
            'aFilter'                       => $aFilter,
            'iOffset'                       => $iOffset,
            'oPaginator'                    => $oPaginator,
            'optionStatusCardTrans'         => $optionStatusCardTrans,
            'optionPaymentType'             => $optionPaymentType,
            'optionTransType'               => $optionTransType,
            'optionProvince'                => $optionProvince,
            'optionCardPartner'             => $optionCardPartner,
        ]);
    }
}