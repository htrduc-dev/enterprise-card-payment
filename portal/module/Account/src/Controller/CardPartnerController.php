<?php

namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

use Account\Model\CardPartnerTable;
use Account\Model\CardPartnerPaymentTable;
use Base\Model\CardPartnerFileTable;
use Base\Model\CardPartnerContractTable;
use Account\Form\EditCardPartnerForm;
use Base\Model\DiscountTable;


class CardPartnerController extends AbstractActionController
{
    private $aGlobalConfig;
    private $cardPartnerTable;
    private $cardPartnerPaymentTable;
    private $cpFileTable;
    private $cpContractTable;
    private $discountTable;

    public function __construct(
        $aGlobalConfig,
        CardPartnerTable $cardPartnerTable,
        CardPartnerPaymentTable $cardPartnerPaymentTable,
        CardPartnerFileTable $cpFileTable,
        CardPartnerContractTable $cpContractTable,
        DiscountTable $discountTable
    ) {
        $this->aGlobalConfig                    = $aGlobalConfig;
        $this->cardPartnerTable                 = $cardPartnerTable;
        $this->cardPartnerPaymentTable          = $cardPartnerPaymentTable;
        $this->cpFileTable                      = $cpFileTable;
        $this->cpContractTable                  = $cpContractTable;
        $this->discountTable                    = $discountTable;
    }
    // -----------------------------
    public function indexAction()
    {
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'id'                => $this->CurrentAccount()->id,
        );

        $infoData = $this->cardPartnerTable->getDataV2($aFilterData);

        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('/');
            exit();
        }

        $aFile = $this->cpFileTable->fetchData($aFilterData);

        $aFilterData['card_type'] = 0;
        $infoContract_TS = $this->cpContractTable->getDataV4($aFilterData);

        $aFilterData['card_type'] = 1;
        $infoContract_TT = $this->cpContractTable->getDataV4($aFilterData);


        $oForm = new EditCardPartnerForm();

        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            if ($oForm->isValid()) {

                $aData = $oForm->getData();
                $aData['modidate'] = date("Y-m-d H:i:s");
                unset($aData['csrf']);

                $this->cardPartnerTable->update($this->CurrentAccount()->id, $aData);
                $this->flashMessenger()->addSuccessMessage('Bạn đã sửa thông tin người liên hệ thành công.');
                return $this->redirect()->toRoute('account/card-partner');
            }
        }

        $aContactData = array(
            'contact_name'          => $infoData->contact_name,
            'contact_phone'         => $infoData->contact_phone,
            'contact_email'         => $infoData->contact_email,
            'contact_mail'          => $infoData->contact_mail,
            'partner_scale'         => $infoData->partner_scale,
            'bank_account'          => $infoData->bank_account,
        );

        $oForm->setData($aContactData);
        
        
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'card_partner_id'   => $this->CurrentAccount()->id,
            'card_type'         => 0
        );
        $aPostpaidContract = $this->cpContractTable->getList($aFilter);

        return new ViewModel([
            'infoData'                  => $infoData,
            'optionPersionalType'       => $this->optionPersionalType(),
            'aFile'                     => $aFile,
            'infoContract_TT'           => $infoContract_TT,
            'aConfig'                   => $this->aGlobalConfig['img_static'],
            'oForm'                     => $oForm,
            'aPostpaidContract'         => $aPostpaidContract
        ]);
    }
    
    public function showDiscountAction()
    {
        
        $iDiscountId = $this->params()->fromQuery('discount_id');
        
        $infoDiscount = array();
        if ( $iDiscountId > 0 ) {
            $infoDiscount = $this->discountTable->getData($iDiscountId);
            
            $aFilterDetail = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'discount_id'   => $iDiscountId
            );
            $infoDiscount->detailList = $this->discountTable->getListDetail($aFilterDetail);
        }
        
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoDiscount'                  => $infoDiscount,
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }

    protected function optionPersionalType()
    {
        return [
            '0' => 'Doanh nghiệp',
            '1' => 'Cá nhân',
            '2' => 'Văn phòng đại diện',
            '3' => 'CN - Cty thành viên',
        ];
    }

    public function payAction()
    {

        if ($this->getRequest()->isPost()) {

            echo 1;
            exit();

            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'id'                => $this->CurrentAccount()->id,
            );

            $infoData = $this->cardPartnerTable->getDataV2($aFilterData);

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            $aData = $this->getRequest()->getPost()->toArray();

            if ($aData['amount'] > 0 && $aData['amount'] <= $infoData->partner_debt) {

                $insertData['company_id']               = $this->CurrentAccount()->company_id;
                $insertData['province_id']              = $this->CurrentAccount()->province_id;
                $insertData['card_partner_id']          = $this->CurrentAccount()->id;
                $insertData['agency_id']                = $this->CurrentAccount()->id;
                $insertData['old_balance']              = $infoData['partner_debt'];
                $insertData['balance']                  = $aData['amount'];
                $insertData['new_balance']              = $infoData['partner_debt'] - $aData['amount'];
                $insertData['created_date']             = date("Y-m-d H:i:s");
                $insertData['pay_type']                 = 1;

                $lastInsertData = $this->cardPartnerPaymentTable->add($insertData);

                // echo "<pre>";
                // print_r($lastInsertData);
                // echo "</pre>";
                // exit();

                // Cổng thanh toán VnPay
                $order_id       = $lastInsertData->id;
                $order_desc     = 'Thanh toán công nợ';
                $order_type     = 'billpayment';
                $amount         = $lastInsertData->balance;
                $sKey           = getenv('VNPAY_HASH_SECRET');
                $str            = $order_id . $sKey . $amount;

                //$web_url 		= 'http://partner.local/base-partner';
                //$web_ipn_url 	= 'http://partner.local/api-pay-partner';

                $web_url            = 'http://portal.ecard.localhost/account/card-partner';
                // $web_ipn_url        = 'http://portal.ecard.localhost/account/api-pay';
                $sSignature         = strtoupper(md5($str));

                $url = getenv('VNPAY_GATEWAY_URL');
                $data = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,

                    'order_id'          => $order_id,
                    'order_desc'        => $order_desc,
                    'order_type'        => $order_type,
                    'amount'            => $amount,
                    'web_url'           => $web_url,
                    // 'web_ipn_url'       => $web_ipn_url,
                    'signature'         => $sSignature,
                );

                // use key 'http' even if you send the request to https://...
                $options = array(
                    'http' => array(
                        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                        'method' => 'POST',
                        'content' => http_build_query($data),
                    ),
                );

                $context = stream_context_create($options);
                $reponse = file_get_contents($url, false, $context);

                // echo "<pre>";
                // print_r(json_encode($reponse));
                // echo "</pre>";
                // exit();

                echo json_encode($reponse);
            } else {
                echo 'Số tiền thanh toán không hợp lệ';
                exit();
            }
        }
        exit();
    }

    public function apiPayAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {

            echo 'okie';
            exit();

            $aData = $oRequest->getPost()->toArray();

            if ($aData != NULL && $aData['order_id'] != NULL) {

                $iCardPartnerPaymentLogId = $aData['order_id'];
                $infoCardPartnerPaymentLog = $this->entityManager->getRepository(CardPartnerPaymentLog::class)->findOneById($iCardPartnerPaymentLogId);

                if ($infoCardPartnerPaymentLog != NULL) {

                    if ($infoCardPartnerPaymentLog->status == 0) {

                        if ($aData['response_code'] == '00') {

                            $bUpdateStatus = $this->cardPartnerPaymentLogManager->updateStatus($infoCardPartnerPaymentLog);

                            if ($bUpdateStatus) {

                                $id = $infoCardPartnerPaymentLog->cardPartnerId;

                                $oCardPartner = $this->entityManager->getRepository(CardPartner::class)->findOneById($id);

                                if ($oCardPartner != NULL) {

                                    $updateData['partner_debt'] = $oCardPartner->getPartnerDebt() - $aData['amount'];

                                    $bUpdate = $this->cardPartnerManager->update($oCardPartner, $updateData);

                                    if ($bUpdate) {
                                        echo "GD Thanh cong";
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        echo -1;
        exit();
    }
    

}
