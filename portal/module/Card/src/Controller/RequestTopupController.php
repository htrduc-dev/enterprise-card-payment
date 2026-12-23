<?php

namespace Card\Controller;

use Base\Model\DiscountPrepaidTable;
use Card\Form\RequestTopupForm;
use Card\Model\CardInfoTable;
use Card\Model\RequestTopupTable;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\View\Model\JsonModel;

class RequestTopupController extends AbstractActionController
{
    private $cardInfoTable;
    private $requestTopupTable;
    private $discountPrepaidTable;

    public function __construct(
        CardInfoTable $cardInfoTable,
        RequestTopupTable $requestTopupTable,
        DiscountPrepaidTable $discountPrepaidTable
    )
    {
        $this->cardInfoTable = $cardInfoTable;
        $this->requestTopupTable = $requestTopupTable;
        $this->discountPrepaidTable = $discountPrepaidTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = [];

        $iLimit = 30;
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->requestTopupTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);



        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
        ]);
    }

    public function addAction()
    {
        $infoAccount = $this->CurrentAccount();
        $oForm = new RequestTopupForm();

        $aFilterOption = [
            'company_id' => $infoAccount->company_id,
            'card_partner_id' => $infoAccount->id,
        ];
        $optionDiscountPrepaid = $this->SettingOption()->optionDiscountPrepaidClient($aFilterOption);
        $oForm->get('discount_prepaid_id')->setValueOptions($optionDiscountPrepaid);

        $aDataCard = [];
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();

                $aData['company_id']        = $infoAccount->company_id;
                $aData['province_id']       = $infoAccount->province_id;
                $aData['card_partner_id']   = $infoAccount->id;

                $aData['request_purpose']   = 1;
                $aData['payment_type']      = 1;
                $aData['request_from']      = 2;

                $aData['code'] = $this->generateCode($aData);


                $iTotalCard = 0;
                $iTotalAmount = 0;
                $aCardAmount = isset($aPostData['cardAmount']) ? $aPostData['cardAmount'] : [];
                if ( count($aCardAmount) > 0 ) {
                    foreach ($aCardAmount as $iCardId => $iCardAmount) {
                        $iTotalAmount = $iTotalAmount + $iCardAmount;
                        $iTotalCard++;
                    }
                }

                $aData['number_of_card'] = $iTotalCard;
                if ($iTotalAmount == $aData['topup_amount']) {
                    unset($aData['csrf']);
                    $iRequestTopupId = $this->requestTopupTable->add($aData);
                    if ($iRequestTopupId > 0) {
                        $aDataDetail = [
                            'company_id'            => $infoAccount->company_id,
                            'request_topup_id'      => $iRequestTopupId,
                            'card_id'               => 0,
                            'card_amount'           => 0,
                            'status'                => 1
                        ];

                        $aCardAmount = isset($aPostData['cardAmount']) ? $aPostData['cardAmount'] : [];
                        if ( count($aCardAmount) > 0 ) {
                            foreach ($aCardAmount as $iCardId => $iCardAmount) {
                                if ( $iCardId > 0 && $iCardAmount > 0 ) {
                                    $aDataDetail['card_id']         = $iCardId;
                                    $aDataDetail['card_amount']     = $iCardAmount;
                                    $this->requestTopupTable->addDetail($aDataDetail);
                                }

                            }
                        }
                    }

                    $this->redirect()->toUrl('/card/request-topup');
                }
                else {

                }


            }


            if ( isset($aPostData['cardAmount']) ) {
                $aCardNumber = isset($aPostData['cardNumber']) ? $aPostData['cardNumber'] : [];
                foreach ($aPostData['cardAmount'] as $key => $value) {
                    $aDataCard[] = [
                        'card_id'               => $key,
                        'card_number'           => '',
                        'card_number_show'      => isset($aCardNumber[$key]) ? $aCardNumber[$key] : '',
                        'amount'                => (int)$value,
                    ];
                }
            }

        }

        return new ViewModel([
            'oForm'         => $oForm,
            'aDataCard'     => $aDataCard
        ]);
    }

    public function getPriceAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'    => $infoAccount->company_id,
            'province_id'   => $infoAccount->province_id,
        );

        $iDiscount = 0;
        $iTotalAmount = 0;
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();

            if ( isset($aPostData['topup_amount']) ) {
                $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
                $iTotalAmount = $oFilterNumber->filter($aPostData['topup_amount']);
            }
            $iDiscountPrepaidId = isset($aPostData['discount_prepaid_id']) ? $aPostData['discount_prepaid_id'] : 0;

            if ($iDiscountPrepaidId > 0) {
                $infoDiscountPrepaid = $this->discountPrepaidTable->getData($iDiscountPrepaidId);
                if ( isset($infoDiscountPrepaid['id']) ) {
                    $aFilter['discount_prepaid_id'] = $infoDiscountPrepaid['id'];
                    $aDiscountPrepaidDetail = $this->discountPrepaidTable->getListDetail($aFilter);

                    if ($infoDiscountPrepaid['type'] == 1) { // Khung luỹ tiến
                        foreach ($aDiscountPrepaidDetail as $item) {
                            $iDiscountItem = 0;
                            if ( $item['limit_up'] > 0 ) {
                                if ($iTotalAmount > $item['limit_up']) {
                                    $iDiscountItem = ($item['limit_up'] - $item['limit_down']) * ($item['discount_rate'] / 100);
                                }
                                else {
                                    if ($iTotalAmount > $item['limit_down']) {
                                        $iDiscountItem = ($iTotalAmount - $item['limit_down']) * ($item['discount_rate'] / 100);
                                    }
                                }
                            }
                            else {
                                if ( $iTotalAmount > $item['limit_down'] ) {
                                    $iDiscountItem = ($iTotalAmount - $item['limit_down']) * ($item['discount_rate'] / 100);
                                }
                            }
                            $iDiscount = $iDiscount + (int)$iDiscountItem;
                        }
                    }
                    elseif ($infoDiscountPrepaid['type'] == 2) { // Khung trực tiếp theo phần trăm
                        $perRate = 0;
                        foreach ($aDiscountPrepaidDetail as $item) {
                            $perRate = $item['discount_rate'];
                        }

                        $iDiscount = $iTotalAmount * ($perRate / 100);
                    }
                }
            }
        }

        $iPrice = (int)$iTotalAmount - (int)$iDiscount;
        if ($iPrice < 0) {
            $iPrice = 0;
        }
        $aResult = array(
            'total_amount' => $iTotalAmount,
            'discount' => $iDiscount,
            'price' => $iPrice,
        );
        return new JsonModel($aResult);
    }

    protected function generateCode($aData)
    {
        $sResult = 'TTT';

        if ( isset($aData['province_id']) && $aData['province_id'] > 0 ) {
            $infoProvince = $this->CommonFunction()->getInfoProvince($aData['province_id']);
            if ( !empty($infoProvince['code']) ) {
                $sResult = $sResult . $infoProvince['code'];
            }
        }

        $sResult = $sResult . date('y');

        $sSuffix = $this->requestTopupTable->generateCode($aData);
        if ( !empty($sSuffix) ) {
            $sResult = $sResult . $sSuffix;
        }

        return $sResult;
    }
}