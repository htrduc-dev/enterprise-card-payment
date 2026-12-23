<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerPaymentTable;
use CardPartner\Form\CardPartnerPaymentForm;
use CardPartner\Export\CardPartnerExport;
use CardPartner\Form\CardPartnerLimitForm;
use Laminas\View\Model\JsonModel;
use CardPartner\Model\CardPartnerContractTable;

class CardPartnerController extends AbstractActionController
{
    private $cardPartnerTable;
    private $cardPartnerPaymentTable;
    private $cpContractTable;

    public function __construct(CardPartnerTable $cardPartnerTable, CardPartnerPaymentTable $cardPartnerPaymentTable, CardPartnerContractTable $cpContractTable)
    {
        $this->cardPartnerTable             = $cardPartnerTable;
        $this->cardPartnerPaymentTable      = $cardPartnerPaymentTable;
        $this->cpContractTable              = $cpContractTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                      => $this->params()->fromQuery('name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'partner_type'              => $this->params()->fromQuery('partner_type'),
        );


        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPersionalType'       => $this->optionPersionalType(),
        ]);

        return new ViewModel();
    }

    

    public function invoiceAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                      => $this->params()->fromQuery('name'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'partner_type'              => 'all',
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );

        if ($aFilter['act'] == 2) {
            $aResult = $this->cardPartnerTable->getListInvoice($infoAccount, $aFilter);

            $oExport = new CardPartnerExport();
            $oExport->invoice($aResult);
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerTable->getListInvoice($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
        ]);
    }

    public function updateInvoiceAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData      = $this->params()->fromPost();
            $sTokenData     = !empty($aPostData['token_data']) ? trim($aPostData['token_data']) : '';
            $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
            $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
            if (!$bolPermission) {
                echo -1;
                exit();
            }

            $iCardPartnerId  = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $iCardPartnerId,
                );

                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if (!isset($infoData['id'])) {
                    echo -1;
                    exit();
                }

                $infoDataParent = [
                    'tax_code' => '',
                    'address' => '',
                ];
                if ($infoData['parent_id'] > 0) {
                    $infoDataParent = $this->cardPartnerTable->getData($infoData['parent_id']);
                    if (isset($infoDataParent['id'])) {
                        $infoData['parent_name'] = $infoDataParent['name'];
                    }
                }

                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoData'          => $infoData,
                    'infoDataParent'    => $infoDataParent,
                    'sTokenData'        => $sTokenData,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            } elseif ($sAct == 'update') {

                $sTaxCode           = trim($aPostData['invoice_tax_code']);

                if ($iCardPartnerId > 0 && !empty($sTaxCode)) {

                    $aFilter = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $iCardPartnerId,
                    );

                    $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                    if (isset($infoData['id'])) {
                        $iParentId = (int)$aPostData['parent_id'];
                        if ($iParentId == $infoData['id']) {
                            $iParentId = 0;
                        }

                        $aDataUpdate = array(
                            'parent_id' => $iParentId,
                            'invoice_tax_code' => trim($aPostData['invoice_tax_code']),
                            'invoice_address' => trim($aPostData['invoice_address']),
                        );

                        $this->cardPartnerTable->update($iCardPartnerId, $aDataUpdate);
                    }
                }
                echo $iCardPartnerId;
                exit();
            }
        }
    }


    public function updateLimitAction()
    {
        $oForm = new CardPartnerLimitForm();

        if ($this->getRequest()->isPost()) {

            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                $aFilter = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'card_partner_id'   => $aData['card_partner_id'],
                );
                $oCardPartner       = $this->cardPartnerTable->getDataV2($aFilter);
                $iAmountLimit       = $aData['amount_limit'];

                if (isset($oCardPartner->id)) {

                    if ($iAmountLimit > 0) {
                        $aUpdateData = array(
                            'partner_limit' => $iAmountLimit
                        );
                        $this->cardPartnerTable->update($oCardPartner->id, $aUpdateData);

                        $aFilterContract = array(
                            'card_partner_id'   => $oCardPartner->id,
                            'contract_code'     => $oCardPartner->contract_code_postpaid,
                        );
                        $infoContract = $this->cpContractTable->getDataV3($aFilterContract);
                        if (isset($infoContract->id)) {
                            if ($infoContract->unblock_status != 2) {
                                $this->cpContractTable->update($infoContract->id, $aUpdateData);
                            }
                        }

                        $aLogData = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'card_partner_id'       => $oCardPartner->id,
                            'partner_type'          => $oCardPartner->partner_type,
                            'created_by'            => $this->CurrentAccount()->id,
                            'type'                  => 2,
                            'partner_limit'         => $iAmountLimit,
                        );
                        $this->cardPartnerTable->addLogAction($aLogData);
                    }

                    return $this->redirect()->toUrl('/card-partner/cpcommon');
                }
            }
        }

        return new ViewModel([
            'oForm' => $oForm,
        ]);
    }



    public function searchSelectAction()
    {
        $aResult = array();
        $sKeyword = $this->params()->fromQuery('keyword');
        if (!empty($sKeyword)) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'keyword'           => $sKeyword
            );

            $infoAccount = $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardPartnerTable->searchSelect($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }

    public function searchPartnerAction()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        $iStatus    = (int)$this->params()->fromQuery('status', -1);

        if (!empty($sKeyword)) {
            $aFilter = array(
                'keyword'           => $sKeyword,
                'status'            => $iStatus
            );

            $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardPartnerTable->searchPartner($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }

    public function frmSearchPartnerAction()
    {
        $aResult = array();
        $sKeyword = $this->params()->fromQuery('keyword');
        if (!empty($sKeyword)) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'status'            => -1,
                'keyword'           => $sKeyword
            );

            $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardPartnerTable->searchPartner($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }

    public function searchPublishAction()
    {
        $aResult = array();
        $sKeyword = $this->params()->fromQuery('keyword');
        if (!empty($sKeyword)) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'keyword'           => $sKeyword
            );

            $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardPartnerTable->searchPublish($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }

    public function infoPartnerAction()
    {
        $id = (int)$this->params()->fromQuery('card_partner_id', 0);

        $aResult = array();
        if ($id > 0) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'id'                => $id
            );

            $infoCardPartner = $this->cardPartnerTable->getData($id);
            $aResult = (array)$infoCardPartner;
            if ( isset($aResult['id']) ) {
                unset($aResult['partner_pass']);
            }
        }

        return new JsonModel($aResult);
    }

    public function checkPartnerCodeAction()
    {
        $iPartnerId     = (int)$this->params()->fromPost('partner_id', 0);
        $iPartnerType   = (int)$this->params()->fromPost('partner_type', -1);
        $sPartnerCode   = $this->params()->fromPost('partner_code');

        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'partner_type'          => $iPartnerType,
            'partner_code_type'     => $sPartnerCode,
            'id'                    => $iPartnerId,
        );


        if (!empty($aFilter['partner_code_type'])) {
            $infoCardPartner = $this->cardPartnerTable->checkExistCodeType($aFilter);

            if (isset($infoCardPartner['id'])) {
                $aResult = array(
                    'result'    => 1,
                    'message'   => 'Dữ liệu đã tồn tại. Vui lòng nhập dữ liệu khác'
                );
            } else {
                $aResult = array(
                    'result'    => 0,
                    'message'   => ''
                );
            }
        } else {
            $aResult = array(
                'result'    => -1,
                'message'   => 'Thông tin không hợp lệ'
            );
        }

        return new JsonModel($aResult);
    }
}