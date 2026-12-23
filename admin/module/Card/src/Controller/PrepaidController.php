<?php

namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Card\Model\CardInfoTable;
use Card\Model\CardBatchTable;
use Card\Service\CardManager;
use Card\Form\CardAddForm;
use Card\Form\CardAddMultiForm;
use Card\Model\CardBalanceLogTable;
use Card\Model\CardPayTransTable;
use Setting\Model\CompanyConfigTable;
use Card\Form\CardEditForm;
use CardPartner\Model\CardPartnerTable;

class PrepaidController extends AbstractActionController
{
    private $aGlobalConfig;
    private $cardInfoTable;
    private $cardBatchTable;
    private $cardPartnerTable;
    private $cardBalanceLogTable;
    private $cardPayTransTable;
    private $companyConfigTable;
    private $cardManager;

    private $card_type = 1;

    public function __construct($aGlobalConfig, CardInfoTable $cardInfoTable, CardBatchTable $cardBatchTable, CardPartnerTable $cardPartnerTable, CardBalanceLogTable $cardBalanceLogTable, CardPayTransTable $cardPayTransTable, CompanyConfigTable $companyConfigTable, CardManager $cardManager)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->cardInfoTable            = $cardInfoTable;
        $this->cardBatchTable           = $cardBatchTable;
        $this->cardPartnerTable         = $cardPartnerTable;
        $this->cardBalanceLogTable      = $cardBalanceLogTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->companyConfigTable       = $companyConfigTable;
        $this->cardManager              = $cardManager;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'customer_code'         => $this->params()->fromQuery('customer_code'),
            'contract_code'         => $this->params()->fromQuery('contract_code'),
            'card_name'             => $this->params()->fromQuery('card_name'),
            'mobile'                => $this->params()->fromQuery('mobile'),
            'active_status'         => $this->params()->fromQuery('active_status', -1),
            'card_class'            => $this->params()->fromQuery('card_class', -1),
            'unlock'                => $this->params()->fromQuery('unlock'),
            'source'                => $this->params()->fromQuery('source', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardInfoTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionBatch = array();
        if ((int)$aFilter['card_batch_id'] > 0) {
            $infoCardBatch = $this->cardBatchTable->getData($aFilter['card_batch_id']);
            if (isset($infoCardBatch['id'])) {
                $optionBatch = array(
                    $infoCardBatch['id'] => $infoCardBatch['name']
                );
            }
        }

        $optionPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }


        $optionStatus       = $this->StatusOption()->optionCardStatus();
        $optionCardClass    = $this->CardOption()->optionCardClass();
        $optionSource       = $this->CardOption()->optionSource();

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionBatch'           => $optionBatch,
            'optionPartner'         => $optionPartner,
            'optionStatus'          => $optionStatus,
            'optionCardClass'       => $optionCardClass,
            'optionSource'          => $optionSource,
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

            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 0) {
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'card_id'               => $id,
                        'status_new'            => 2,
                        'action_type'           => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->updateActiveStatus($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'mobile'                => $this->params()->fromQuery('mobile'),
            'active_status'         => 0,
            'card_class'            => $this->params()->fromQuery('card_class', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardInfoTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionBatch = array();
        if ((int)$aFilter['card_batch_id'] > 0) {
            $infoCardBatch = $this->cardBatchTable->getData($aFilter['card_batch_id']);
            if (isset($infoCardBatch['id'])) {
                $optionBatch = array(
                    $infoCardBatch['id'] => $infoCardBatch['name']
                );
            }
        }

        $optionPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }


        $optionCardClass    = $this->CardOption()->optionCardClass();
        $optionSource       = $this->CardOption()->optionSource();

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionBatch'           => $optionBatch,
            'optionPartner'         => $optionPartner,
            'optionCardClass'       => $optionCardClass,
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

            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct   = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 2) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 3;
                    else                        $iStatus = 0;

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'card_id'               => $id,
                        'status_new'            => $iStatus,
                        'action_type'           => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->updateActiveStatus($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'mobile'                => $this->params()->fromQuery('mobile'),
            'active_status'         => 2,
            'card_class'            => $this->params()->fromQuery('card_class', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardInfoTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionBatch = array();
        if ((int)$aFilter['card_batch_id'] > 0) {
            $infoCardBatch = $this->cardBatchTable->getData($aFilter['card_batch_id']);
            if (isset($infoCardBatch['id'])) {
                $optionBatch = array(
                    $infoCardBatch['id'] => $infoCardBatch['name']
                );
            }
        }

        $optionPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }

        $optionCardClass    = $this->CardOption()->optionCardClass();
        $optionSource       = $this->CardOption()->optionSource();

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionBatch'               => $optionBatch,
            'optionPartner'             => $optionPartner,
            'optionCardClass'           => $optionCardClass,
        ]);
    }

    public function statusExpertiseAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['card_id']) ? (int)$aPostData['card_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 3) {
                    $aDataUpdate = array(
                        'active_status' => 1
                    );
                    $this->cardInfoTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_id'               => $id,
                        'card_type'             => $this->card_type,
                        'action_type'           => 3,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'mobile'                => $this->params()->fromQuery('mobile'),
            'active_status'         => 3,
            'card_class'            => $this->params()->fromQuery('card_class', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardInfoTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionBatch = array();
        if ((int)$aFilter['card_batch_id'] > 0) {
            $infoCardBatch = $this->cardBatchTable->getData($aFilter['card_batch_id']);
            if (isset($infoCardBatch['id'])) {
                $optionBatch = array(
                    $infoCardBatch['id'] => $infoCardBatch['name']
                );
            }
        }

        $optionPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }

        $optionCardClass    = $this->CardOption()->optionCardClass();
        $optionSource       = $this->CardOption()->optionSource();

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionBatch'           => $optionBatch,
            'optionPartner'         => $optionPartner,
            'optionCardClass'       => $optionCardClass,
        ]);
    }

    public function addAction()
    {
        $oForm = new CardAddForm($this->card_type);

        $optionCardClass    = $this->CardOption()->optionCardClass();
        $oForm->get('card_class')->setValueOptions($optionCardClass);

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $this->addCard($aData);

                $aDataUpdate = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'card_partner_id'       => $aData['card_partner_id'],
                    'card_batch_id'         => $aData['card_batch_id'],
                    'card_type'             => $this->card_type
                );
                $this->cardInfoTable->updateNumberCard($aDataUpdate);

                return $this->redirect()->toRoute('card/prepaid');
            } 
            else {
                $iPartnerId = (int)$oForm->get('card_partner_id')->getValue();
                $sPartnerName = $oForm->get('customer_name')->getValue();
                if ($iPartnerId > 0) {
                    $aCardPartnerSelect = array(
                        $iPartnerId => $sPartnerName
                    );
                    $oForm->get('card_partner_id')->setValueOptions($aCardPartnerSelect);
                }
            }
        }


        $iCardBatchId = $this->params()->fromQuery('card_batch_id', 0);
        if ($iCardBatchId > 0) {
            $infoCardBatch = $this->cardBatchTable->getData($iCardBatchId);
            if (isset($infoCardBatch['card_partner_id']) && $infoCardBatch['card_partner_id'] > 0) {
                $infoCardPartner = $this->cardPartnerTable->getData($infoCardBatch['card_partner_id']);
                if (isset($infoCardPartner['id'])) {
                    $optionCardPartner = array(
                        $infoCardPartner['id'] => $infoCardPartner['name']
                    );
                    $oForm->get('card_partner_id')->setValueOptions($optionCardPartner);
                    $oForm->get('card_partner_id')->setValue($infoCardPartner['id']);
                    $oForm->get('customer_code')->setValue($infoCardPartner['customer_code']);
                    $oForm->get('customer_name')->setValue($infoCardPartner['name']);
                    $oForm->get('address')->setValue($infoCardPartner['address']);
                }

                $aFilterBatch = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $infoCardBatch['card_partner_id'],
                    'card_type'             => $this->card_type,
                );

                $optionCardBatch = array();
                $infoAccount = $this->CurrentAccount();
                $aResultBatch = $this->cardBatchTable->optionSelect($infoAccount, $aFilterBatch);
                foreach ($aResultBatch as $item) {
                    $optionCardBatch[$item['id']] = $item['name'];
                }

                $oForm->get('card_batch_id')->setValueOptions($optionCardBatch);
                $oForm->get('card_batch_id')->setValue($iCardBatchId);
            }
        }


        return new ViewModel([
            'oForm' => $oForm

        ]);
    }


    public function editAction()
    {
        $sToken = $this->params()->fromQuery('token_data');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            return $this->redirect()->toRoute('card/prepaid');
            exit();
        }


        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterInfo = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_id'               => $id,
        );
        $infoData = $this->cardInfoTable->getDataV2($aFilterInfo);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card/prepaid');
            exit();
        } else {
            if ($infoData['active_status'] != 0) {
                return $this->redirect()->toRoute('card/prepaid');
                exit();
            }
        }

        $oForm = new CardEditForm();

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                unset($aData['csrf']);
                $this->cardInfoTable->update($id, $aData);

                return $this->redirect()->toRoute('card/prepaid');
            }
        }

        $oForm->bind($infoData);
        return new ViewModel([
            'oForm' => $oForm,
            'infoData' => $infoData,
        ]);
    }


    public function addMultiAction()
    {
        $oForm = new CardAddMultiForm($this->card_type);

        $optionCardClass    = $this->CardOption()->optionCardClass();
        $oForm->get('card_class')->setValueOptions($optionCardClass);

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $sBatchName = $aData['contract_code'] . "_" . $aData['batch_name'];
                $aBatchData = array(
                    'agency_id'         => $this->CurrentAccount()->id,
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'name'              => $sBatchName,
                    'code'              => $aData['contract_code'],
                    'issue_number'      => $aData['issue_number'],
                    'card_type'         => $this->card_type,
                    'active_status'     => 0,
                    'card_partner_id'   => $aData['card_partner_id'],
                );
                $aData['card_batch_id'] = $this->cardBatchTable->add($aBatchData);


                $this->addCard($aData);

                $aDataUpdate = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'card_partner_id'       => $aData['card_partner_id'],
                    'card_batch_id'         => $aData['card_batch_id'],
                    'card_type'             => $this->card_type
                );
                $this->cardInfoTable->updateNumberCard($aDataUpdate);

                return $this->redirect()->toRoute('card/prepaid');
            } 
            else {

                $iPartnerId = (int)$oForm->get('card_partner_id')->getValue();
                $sPartnerName = $oForm->get('customer_name')->getValue();
                if ($iPartnerId > 0) {
                    $aCardPartnerSelect = array(
                        $iPartnerId => $sPartnerName
                    );
                    $oForm->get('card_partner_id')->setValueOptions($aCardPartnerSelect);
                }
            }
        }

        return new ViewModel([
            'oForm' => $oForm

        ]);
    }


    public function updatePinAction()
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

            $id   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (!isset($infoData['id'])) {
                    echo -1;
                    exit();
                }

                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoData'          => $infoData,
                    'sTokenData'        => $sTokenData,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            } elseif ($sAct == 'update') {

                $sCardPin = trim($aPostData['card_pin']);

                if ($id > 0 && !empty($sCardPin)) {
                    $aFilter = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_id'               => $id,
                    );

                    $infoData = $this->cardInfoTable->getDataV2($aFilter);
                    if (isset($infoData['id'])) {
                        $sCardPinHash = $this->cardManager->createPin($sCardPin);
                        $aDataUpdate = array(
                            'card_pin' => $sCardPinHash
                        );
                        $this->cardInfoTable->update($id, $aDataUpdate);
                    }
                }
                echo $id;
                exit();
            }
        }
    }



    public function lockAction()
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

            $id   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (isset($infoData['unblock_status']) && $infoData['unblock_status'] == 1) {
                    $aDataUpdate = array(
                        'unblock_status' => 0
                    );
                    $this->cardInfoTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_id'               => $id,
                        'card_type'             => $infoData['card_type'],
                        'action_type'           => 2,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }
    }


    public function openAction()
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

            $id   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (isset($infoData['unblock_status']) && $infoData['unblock_status'] == 0) {
                    $aDataUpdate = array(
                        'unblock_status' => 1
                    );
                    $this->cardInfoTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_id'               => $id,
                        'card_type'             => $infoData['card_type'],
                        'action_type'           => 1,
                        'created_by'            => $this->CurrentAccount()->id,
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }
    }


    public function topupAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aPostData      = $oRequest->getPost()->toArray();
            $sTokenData     = !empty($aPostData['token_data']) ? trim($aPostData['token_data']) : '';
            $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
            $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
            if (!$bolPermission) {
                echo -1;
                exit();
            }

            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iBalance = 0;
            if (isset($aPostData['balance'])) {
                $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
                $iBalance = $oFilterNumber->filter($aPostData['balance']);
            }

            $aFilterCard = array(
                'card_id'       => $id,
                'company_id'    => $this->CurrentAccount()->company_id,
                'province_id'   => $this->CurrentAccount()->province_id,
            );
            $infoCard = $this->cardInfoTable->getDataV2($aFilterCard);

            if (isset($infoCard['id']) && $iBalance >= 100000) {
                $aDataBalance = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'card_id'           => $infoCard['id'],
                    'balance'           => $iBalance,
                    'user_id'           => $this->CurrentAccount()->id,
                );
                $this->cardInfoTable->topupPrepaid($aDataBalance);

                $this->flashMessenger()->addSuccessMessage('Đã nạp tiền cho chủ thẻ: ' . $infoCard['card_name']);
                exit();
            }
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'card_type'             => $this->card_type,
        );
        $iLimit = 15;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardInfoTable->searchCardPrepaid($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionBatch = array();
        if ((int)$aFilter['card_batch_id'] > 0) {
            $infoCardBatch = $this->cardBatchTable->getData($aFilter['card_batch_id']);
            if (isset($infoCardBatch['id'])) {
                $optionBatch = array(
                    $infoCardBatch['id'] => $infoCardBatch['name']
                );
            }
        }

        $optionPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }


        // Render the view template
        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionBatch'       => $optionBatch,
            'optionPartner'     => $optionPartner,
        ]);
    }

    public function logTopupAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'card_type'             => $this->card_type,
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardBalanceLogTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'agency_id'             => $this->CurrentAccount()->id,
            'agency_privacy'        => $this->CurrentAccount()->privacy,
            'card_type'             => $this->card_type,
        );
        $optionBatch = $this->CardOption()->optionCardBatch($aFilterOption);
        $optionPartner = $this->CardPartnerOption()->optionCardPartner($aFilterOption);

        // Render the view template
        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionBatch'       => $optionBatch,
            'optionPartner'     => $optionPartner,
        ]);
    }

    public function transAction()
    {
        $infoAccount = $this->CurrentAccount();

        $aFilter = array(
            'card_type'             => $this->card_type,
            'card_number'           => $this->params()->fromQuery('card_number'),
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'driver_name'           => $this->params()->fromQuery('driver_name'),
            'amount'                => $this->params()->fromQuery('amount'),
            'request_id'            => $this->params()->fromQuery('request_id'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTransTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);


        $iTotalAmount = 0;
        return new ViewModel([
            'iOffset'             => $iOffset,
            'oPaginator'          => $oPaginator,
            'aFilter'             => $aFilter,
            'iTotalAmount'        => $iTotalAmount,
        ]);
    }

    public function printerAction()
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

            $id   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_id'               => $id,
                );

                $infoData = $this->cardInfoTable->getDataV2($aFilter);
                if (!isset($infoData['id'])) {
                    echo -1;
                    exit();
                }

                $sTemplate = '';
                $aFilterCompanyConfig = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                );
                $infoCompanyConfig = $this->companyConfigTable->getDataV3($aFilterCompanyConfig);
                if (!empty($infoCompanyConfig['card_prepaid_template'])) {
                    $aConfig = $this->aGlobalConfig['img_static'];
                    $sTemplate = $aConfig['url'] . $infoCompanyConfig['card_prepaid_template'];
                }

                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoData'          => $infoData,
                    'sTemplate'         => $sTemplate,
                    'cardManager'       => $this->cardManager,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            } elseif ($sAct == 'update') {


                if ($id > 0) {
                    $aFilter = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_id'               => $id,
                    );

                    $infoData = $this->cardInfoTable->getDataV2($aFilter);
                    if (isset($infoData['id'])) {

                        $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
                        $aDataUpdate = array(
                            'card_limit' => $oFilterNumber->filter($aPostData['card_limit']),
                            'card_limit_day' => $oFilterNumber->filter($aPostData['card_limit_day']),
                        );
                        $this->cardInfoTable->update($id, $aDataUpdate);
                    }
                }
                echo $id;
                exit();
            }
        }
    }

    protected function addCard($aData)
    {

        $aCardData['agency_id']         = $this->CurrentAccount()->id;
        $aCardData['company_id']        = $this->CurrentAccount()->company_id;
        $aCardData['province_id']       = $this->CurrentAccount()->province_id;
        $aCardData['card_type']         = $this->card_type;
        $aCardData['prepaid_type']      = 1;
        $aCardData['active_status']     = 0;
        $aCardData['card_class']        = $aData['card_class'];
        $aCardData['card_batch_id']     = $aData['card_batch_id'];

        $aCardData['card_partner_id']   = $aData['card_partner_id'];
        $aCardData['customer_code']     = $aData['customer_code'];
        $aCardData['customer_name']     = $aData['customer_name'];
        $aCardData['contract_code']     = $aData['contract_code'];
        $aCardData['address']           = $aData['address'];
        $aCardData['mobile']            = $aData['mobile'];
        $aCardData['card_name']         = $aData['card_name'];

        $aCardData['issued_date']       = $aData['issued_date'];
        $aCardData['expiry_date']       = $aData['expiry_date'];
        $aCardData['balance']           = $aData['balance'];

        if (!empty($aData['card_pin'])) {
            $aCardData['card_pin'] = $this->cardManager->createPin($aData['card_pin']);
        }

        $aFilterCardBank = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'card_partner_id'   => $aCardData['card_partner_id'],
            'card_type'         => $this->card_type,
        );

        for ($i = 0; $i < $aData['issue_number']; $i++) {

            $infoCardBank = $this->cardInfoTable->getDataCardBank($aFilterCardBank);
            if (!empty($infoCardBank['card_token'])) {
                $aCardData['card_prefix']   = $infoCardBank['card_prefix'];
                $aCardData['card_suffix']   = $infoCardBank['card_suffix'];
                $aCardData['card_token']    = $infoCardBank['card_token'];
                $aCardData['card_number']   = $infoCardBank['card_prefix'] . '***' . $aCardData['card_suffix'];
            }

            $aCardData['card_id'] = $this->cardInfoTable->add($aCardData);

            if ((int)$aCardData['card_id'] > 0) {
                $sUrlQR = $this->cardManager->generateQRCode($aCardData, $this->aGlobalConfig['img_static']);
                if (!empty($sUrlQR)) {
                    $this->cardInfoTable->update($aCardData['card_id'], ['qr_url' => $sUrlQR]);
                }
            }
        }
    }
}