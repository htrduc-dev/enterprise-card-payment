<?php

namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Card\Model\CardInfoTable;
use Card\Model\CardBatchTable;
use CardPartner\Model\CardPartnerTable;
use Laminas\View\Model\JsonModel;
use Card\Form\CardBatchEditForm;
use Card\Service\CardManager;

class BatchController extends AbstractActionController
{
    private $cardInfoTable;
    private $cardBatchTable;
    private $cardPartnerTable;
    private $cardManager;

    public function __construct(CardInfoTable $cardInfoTable, CardBatchTable $cardBatchTable, CardPartnerTable $cardPartnerTable, CardManager $cardManager)
    {
        $this->cardInfoTable        = $cardInfoTable;
        $this->cardBatchTable       = $cardBatchTable;
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->cardManager          = $cardManager;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                  => $this->params()->fromQuery('name'),
            'code'                  => $this->params()->fromQuery('code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'card_type'             => $this->params()->fromQuery('card_type', 0),
            'active_status'         => $this->params()->fromQuery('active_status', -1),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardBatchTable->getList($infoAccount, $aFilter);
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

        if (!empty($aFilter['code'])) {
            $aFilterCardPartner = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'province_id'           => $this->CurrentAccount()->province_id,
                'contract_code'         => $aFilter['code'],
            );
            $infoCardPartner = $this->cardPartnerTable->getDataByContractCode($aFilterCardPartner);
        }

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionStatus'          => $this->StatusOption()->optionCardBatchStatus(),
            'optionCardType'        => $this->optionCardType(),
            'optionCardPartner'     => $optionCardPartner,
            'infoCardPartner'       => $infoCardPartner
        ]);
    }

    public function statusCreationAction()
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

            $iCardBatchId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            if ($iCardBatchId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);

                if (isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 0) {
                    $aDataUpdate = array(
                        'active_status' => 2
                    );

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $infoCardBatch['card_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => 0,
                        'status_step_new'       => 2,
                    );
                    $iLogId = $this->cardInfoTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->cardBatchTable->updateStatus($aDataUpdate);
                    }
                }
            }
            echo $iCardBatchId;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->params()->fromQuery('card_type', 0),
            'status'                => 0,
            'name'                  => $this->params()->fromQuery('name'),
            'code'                  => $this->params()->fromQuery('code'),
            'card_partner_id'       => (int)$this->params()->fromQuery('card_partner_id'),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardBatchTable->getListPendingV2($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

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
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionCardType'        => $this->optionCardType(),
            'optionCardPartner'     => $optionCardPartner
        ]);
    }

    public function statusCensorAction()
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

            $iCardBatchId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($iCardBatchId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);

                if (isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 2) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 3;
                    else                        $iStatus = 0;

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $infoCardBatch['card_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => 2,
                        'status_step_new'       => $iStatus,
                    );
                    $iLogId = $this->cardInfoTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->cardBatchTable->updateStatus($aDataUpdate);
                    }
                }
            }
            echo $iCardBatchId;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->params()->fromQuery('card_type', 0),
            'status'                => 2,
            'name'                  => $this->params()->fromQuery('name'),
            'code'                  => $this->params()->fromQuery('code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardBatchTable->getListPendingV2($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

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
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionCardType'        => $this->optionCardType(),
            'optionCardPartner'     => $optionCardPartner
        ]);
    }

    public function statusExpertiseAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($iCardBatchId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);

                if (isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 3) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $infoCardBatch['card_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => 3,
                        'status_step_new'       => $iStatus,
                    );
                    $iLogId = $this->cardInfoTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->cardBatchTable->updateStatus($aDataUpdate);
                    }
                }
            }
            echo $iCardBatchId;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->params()->fromQuery('card_type', 0),
            'status'                => 3,
            'name'                  => $this->params()->fromQuery('name'),
            'code'                  => $this->params()->fromQuery('code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardBatchTable->getListPendingV2($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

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
            'aFilter'               => $aFilter,
            'oPaginator'            => $oPaginator,
            'optionCardType'        => $this->optionCardType(),
            'optionCardPartner'     => $optionCardPartner
        ]);
    }

    public function editAction()
    {
        $id = $this->params()->fromQuery('batch_id');
        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'batch_id'              => $id,
        );
        $infoData = $this->cardBatchTable->getDataV2($aFilter);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card/batch');
            exit();
        }

        $oForm = new CardBatchEditForm();

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $aDataUpdate = array(
                    'name' => $aData['batch_name'],
                    'code' => $aData['batch_code'],
                );

                $this->cardBatchTable->update($id, $aDataUpdate);
                return $this->redirect()->toRoute('card/batch');
            }
        }

        $oForm->get('batch_name')->setValue($infoData->name);
        $oForm->get('batch_code')->setValue($infoData->code);

        return new ViewModel([
            'oForm' => $oForm,
            'infoData' => $infoData,
        ]);
    }

    public function openCardAction()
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

            $iCardBatchId   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($iCardBatchId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                if (isset($infoCardBatch['id']) && $infoCardBatch['active_status'] == 1) {
                    $aDataUpdate = array(
                        'company_id'    => $this->CurrentAccount()->company_id,
                        'batch_id'      => $infoCardBatch['id'],
                        'islock'        => 1
                    );
                    $this->cardBatchTable->isLockCard($aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $infoCardBatch['id'],
                        'card_type'             => $infoCardBatch['card_type'],
                        'action_type'           => 1,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => ''
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $iCardBatchId;
            exit();
        }
    }


    public function lockCardAction()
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

            $iCardBatchId   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($iCardBatchId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                if (isset($infoCardBatch['id']) && $infoCardBatch['active_status'] == 1) {
                    $aDataUpdate = array(
                        'company_id'    => $this->CurrentAccount()->company_id,
                        'batch_id'      => $infoCardBatch['id'],
                        'islock'        => 0
                    );
                    $this->cardBatchTable->isLockCard($aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $infoCardBatch['id'],
                        'card_type'             => $infoCardBatch['card_type'],
                        'action_type'           => 2,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => ''
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $iCardBatchId;
            exit();
        }
    }


    public function changePinAction()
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

            $iCardBatchId   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct           = isset($aPostData['act']) ? $aPostData['act'] : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                if (!isset($infoCardBatch['id'])) {
                    echo -1;
                    exit();
                }

                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'sTokenData'            => $sTokenData,
                    'infoCardBatch'         => $infoCardBatch,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            } elseif ($sAct == 'update') {

                $sCardPin = trim($aPostData['card_pin']);
                if ($iCardBatchId > 0 && !empty($sCardPin)) {
                    $aFilter = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'batch_id'               => $iCardBatchId,
                    );

                    $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                    if (isset($infoCardBatch['id']) && $infoCardBatch['active_status'] == 1) {
                        $sCardPinHash = $this->cardManager->createPin($sCardPin);
                        $aDataUpdate = array(
                            'card_pin' => $sCardPinHash
                        );
                        $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);

                        $aLogData = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'card_batch_id'         => $infoCardBatch['id'],
                            'card_type'             => $infoCardBatch['card_type'],
                            'action_type'           => 4,
                            'created_by'            => $this->CurrentAccount()->id,
                            'notes'                 => ''
                        );
                        $this->cardInfoTable->addLogAction($aLogData);
                    }
                }
                echo $iCardBatchId;
                exit();
            }
        }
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
            $aResult = $this->cardBatchTable->searchSelect($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }

    public function optionSelectAction()
    {
        $aResult = array();
        $iCardPartnerId = $this->params()->fromQuery('card_partner_id');
        $iCardType = $this->params()->fromQuery('card_type');
        if ($iCardPartnerId > 0) {
            $aFilter = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'province_id'           => $this->CurrentAccount()->province_id,
                'card_partner_id'       => $iCardPartnerId,
                'card_type'             => $iCardType,
            );

            $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardBatchTable->optionSelect($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }

    public function deleteAction()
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

            $iCardBatchId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            if ($iCardBatchId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);

                if (isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 0) {

                    $aData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'batch_id'              => $iCardBatchId,
                        'notes'                 => trim($aPostData['notes']),
                    );
                    $this->cardBatchTable->delete($aData);
                }
            }
            echo $iCardBatchId;
            exit();
        }
    }

    protected function optionCardType()
    {
        return array(
            '0' => 'Trả sau',
            '1' => 'Trả trước',
        );
    }
}