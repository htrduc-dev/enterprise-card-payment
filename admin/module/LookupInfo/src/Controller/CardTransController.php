<?php

namespace LookupInfo\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use LookupInfo\Model\CardPayTransLookup;
use Laminas\View\Model\ViewModel;
use LookupInfo\Export\CardTransExport;
use CardPartner\Model\CardPartnerTable;

class CardTransController extends AbstractActionController
{
    private $cardPayTransLookup;
    private $cardPartnerTable;

    public function __construct(CardPayTransLookup $cardPayTransLookup, CardPartnerTable $cardPartnerTable)
    {
        $this->cardPayTransLookup   = $cardPayTransLookup;
        $this->cardPartnerTable     = $cardPartnerTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'trans_id'              => $this->params()->fromQuery('trans_id'),
            'request_id'            => $this->params()->fromQuery('request_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'amount'                => $this->params()->fromQuery('amount'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'ref_no'                => $this->params()->fromQuery('ref_no'),
            'status'                => (int)$this->params()->fromQuery('status', -1),
            'payment_type'          => (int)$this->params()->fromQuery('payment_type', 0),
            'trans_type'            => (int)$this->params()->fromQuery('trans_type', 0),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );

        $optionProvince             = $this->CommonOption()->optionProvince();
        $optionStatusCardTrans      = $this->CommonOption()->optionStatusCardTrans();
        $optionPaymentType          = $this->CommonOption()->paymentType();
        $optionTransType            = $this->CardOption()->optionTransType();


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTransLookup->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $infoCardPartner = array();
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionStatusCardTrans'     => $optionStatusCardTrans,
            'optionPaymentType'         => $optionPaymentType,
            'optionProvince'            => $optionProvince,
            'optionCardPartner'         => $optionCardPartner,
            'optionTransType'           => $optionTransType,
        ]);
    }

    public function revenueAgencyAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'status'                => $this->params()->fromQuery('status'),
            'agency_id'             => $this->params()->fromQuery('agency_id'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );


        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTransLookup->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionProvince = $this->CommonOption()->optionProvince();

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionStatus'      => $this->optionLocalStatus(),
            'optionProvince'    => $optionProvince,
        ]);
    }
    
}