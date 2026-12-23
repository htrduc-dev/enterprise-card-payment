<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerContractTable;
use Laminas\View\Model\ViewModel;
use CardPartner\Form\CPContractAddForm;
use CardPartner\Form\CPContractEditForm;
use Setting\Model\DiscountDetailTable;
use CardPartner\Export\CPContractExport;

class CPContractController extends AbstractActionController
{
    private $aGlobalConfig;
    private $cardPartnerTable;
    private $cpContractTable;
    private $discountDetailTable;
    private $logChangeSaleCodeTable;

    public function __construct(
        $aGlobalConfig,
        CardPartnerTable $cardPartnerTable,
        CardPartnerContractTable $cpContractTable,
        DiscountDetailTable $discountDetailTable
    ) {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->cardPartnerTable         = $cardPartnerTable;
        $this->cpContractTable          = $cpContractTable;
        $this->discountDetailTable      = $discountDetailTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'contract_code'             => $this->params()->fromQuery('contract_code'),
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'discount_id'               => $this->params()->fromQuery('discount_id', 0),
            'card_type'                 => $this->params()->fromQuery('card_type', -1),
            'active_status'             => $this->params()->fromQuery('active_status', -1),
            'unblock_status'            => $this->params()->fromQuery('unblock_status', -1),
            'agency_id'                 => $this->params()->fromQuery('agency_id', 0),
            'import_id'                 => (int)$this->params()->fromQuery('import_id', 0),
            'act'                       => $this->params()->fromQuery('act', 0),
        );

        $optionActiveStatus     = $this->StatusOption()->optionCPContractStatus();
        $optionUnblockStatus    = $this->CommonOption()->optionUnblockStatusContract();


        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }

        if ($aFilter['act'] == 2) {
            $aResult = $this->cpContractTable->getList($infoAccount, $aFilter);
            $aOption = array(
                'optionActiveStatus'         => $optionActiveStatus,
                'optionUnblockStatus'        => $optionUnblockStatus,
                'optionDiscount'             => $optionDiscount,
                'optionAgency'               => $optionAgency,
            );

            $oCardTransExport = new CPContractExport();
            $oCardTransExport->export($aResult, $aOption);  
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpContractTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionActiveStatus'        => $optionActiveStatus,
            'optionUnblockStatus'       => $optionUnblockStatus,
            'optionAgency'              => $optionAgency,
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
                    'contract_id'           => $id,
                );

                $infoData = $this->cpContractTable->getDataV2($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 0) {

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => 2,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->updateStatus($aDataUpdate);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'contract_code'             => $this->params()->fromQuery('contract_code'),
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'discount_id'               => $this->params()->fromQuery('discount_id', 0),
            'card_type'                 => $this->params()->fromQuery('card_type', -1),
            'agency_id'                 => $this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => 0,
        );


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpContractTable->getListPending($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);

        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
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
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionAgency'              => $optionAgency,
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

            $id     = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct   = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'contract_id'           => $id,
                );

                $infoData = $this->cpContractTable->getDataV2($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 2) {

                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 3;
                    else                        $iStatus = 0;

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iStatus,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->updateStatus($aDataUpdate);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'contract_code'             => $this->params()->fromQuery('contract_code'),
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'discount_id'               => $this->params()->fromQuery('discount_id', 0),
            'card_type'                 => $this->params()->fromQuery('card_type', -1),
            'agency_id'                 => $this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => 2,
        );


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpContractTable->getListPending($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);

        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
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
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionAgency'              => $optionAgency,
        ]);
    }


    public function statusExpertiseAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['partner_id']) ? (int)$aPostData['partner_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 3) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;

                    $aDataUpdate = array(
                        'status'            => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'partner_type'          => $infoData['partner_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => $iStatus,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                      => $this->params()->fromQuery('name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'status'                    => 3,
            'type'                      => $this->params()->fromQuery('type', -1),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpContractTable->getListPending($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionStatus = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'aPaginator'                => $aPaginator,
            'optionPartnerType'         => $this->optionPartnerType(),
            'optionStatus'              => $optionStatus,
            ''
        ]);
    }

    public function viewAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();

            $id = isset($aPostData['contract_id']) ? (int)$aPostData['contract_id'] : 0;
            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'contract_id'       => $id,
            );
            $infoData = $this->cpContractTable->getDataView($aFilterData);
            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }


            $viewModel = new ViewModel();
            $viewModel->setVariables(array(
                'infoData'                  => $infoData,
            ));
            $viewModel->setTerminal(true);
            return $viewModel;
        }
        exit();
    }

    public function addAction()
    {

        $sErrorMessage = '';
        $oForm = new CPContractAddForm();

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );

        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $oForm->get('discount_id')->setValueOptions($optionDiscount);

        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;

                if (empty($aData['date_start']))      unset($aData['date_start']);
                if (empty($aData['date_expire']))     unset($aData['date_expire']);

                $infoContract = $this->cpContractTable->checkExist($aData);
                if (!isset($infoContract['id'])) {
                    $infoCardPartner = $this->cardPartnerTable->getData($aData['card_partner_id']);
                    $aData['partner_type']      = $infoCardPartner->partner_type;
                    $aData['agency_followup']   = $this->CurrentAccount()->id;

                    unset($aData['csrf']);

                    $id = $this->cpContractTable->add($aData);
                    if ((int)$id > 0) {
                        if ( $aData['card_type'] == 1 ) {
                            $sContractCode = 'HDTT' . str_pad($id, 6, '0', STR_PAD_LEFT);
                        }
                        else {
                            $sContractCode = 'HDTS' . str_pad($id, 6, '0', STR_PAD_LEFT);
                        }

                        $aUpdate = array(
                            'code'          => $sContractCode,
                        );
                        $this->cpContractTable->update($id, $aUpdate);
                        $this->updateCardPartner($id);

                        $aDataFile = array(
                            'object_id'     => $id,
                            'object_table'  => 'card_partner_contract'
                        );
                        $this->CommonManageFile()->saveMulti($this->CurrentAccount(), $aDataFile);
                    }

                    return $this->redirect()->toRoute('card-partner/contract');
                } 
                else {
                    if ($aData['card_type'] == 0) {
                        $sErrorMessage = 'Khách hàng đã tồn tại hợp đồng cho thẻ trả sau';
                    } elseif ($aData['card_type'] == 1) {
                        $sErrorMessage = 'Khách hàng đã tồn tại hợp đồng cho thẻ trả trước';
                    }
                }
            }

            $iPartnerId = (int)$oForm->get('card_partner_id')->getValue();
            if ($iPartnerId > 0) {
                $infoCardPartner = $this->cardPartnerTable->getData($iPartnerId);
                if (isset($infoCardPartner['id'])) {
                    $aCardPartnerSelect = array(
                        $infoCardPartner['id'] => $infoCardPartner['name']
                    );
                    $oForm->get('card_partner_id')->setValueOptions($aCardPartnerSelect);
                }
            }
        }

        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'status'        => 1
        );
        $aDiscountDetail = $this->discountDetailTable->getList($aFilter);

        return new ViewModel([
            'oForm'                 => $oForm,
            'sErrorMessage'         => $sErrorMessage,
            'aDiscountDetail'       => $aDiscountDetail,
        ]);
    }

    public function editAction()
    {
        $sToken = $this->params()->fromQuery('token');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            return $this->redirect()->toRoute('card-partner/contract');
            exit();
        }


        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'contract_id'       => $id,
        );
        $infoData = $this->cpContractTable->getDataV2($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card-partner/contract');
            exit();
        } 
        else {
            if ( $infoData['active_status'] != 0  ) {
                return $this->redirect()->toRoute('card-partner/contract');
                exit();
            }
        }


        $oForm = new CPContractEditForm();

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );

        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $oForm->get('discount_id')->setValueOptions($optionDiscount);

        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                if (empty($aData['date_start']))      unset($aData['date_start']);
                if (empty($aData['date_expire']))     unset($aData['date_expire']);

                unset($aData['csrf']);

                $this->cpContractTable->update($id, $aData);

                $this->updateCardPartner($id);
                return $this->redirect()->toRoute('card-partner/contract');
            }
        }

        $infoCardPartner = $this->cardPartnerTable->getData($infoData['card_partner_id']);

        $aFilterDiscount = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'status'        => 1
        );
        $aDiscountDetail = $this->discountDetailTable->getList($aFilterDiscount);

        $oForm->setData($infoData);
        return new ViewModel([
            'infoData'              => $infoData,
            'infoCardPartner'       => $infoCardPartner,
            'oForm'                 => $oForm,
            'aConfig'               => $this->aGlobalConfig['img_static'],
            'aDiscountDetail'       => $aDiscountDetail,
        ]);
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

            $iContractId        = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iContractStatus    = 0;
            $sAct               = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($iContractId > 0) {
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'contract_id'       => $iContractId,
                );

                $infoData = $this->cpContractTable->getDataV2($aFilterData);
                if (isset($infoData['id']) && in_array($iContractStatus, [0, 1, 2])) {

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iContractStatus,
                        'type'                  => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->updateStatus($aDataUpdate);
                }
            }
            echo $iContractId;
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

            $iContractId        = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iContractStatus    = 1;
            $sAct               = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($iContractId > 0) {
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'contract_id'       => $iContractId,
                );

                $infoData = $this->cpContractTable->getDataV2($aFilterData);
                if (isset($infoData['id']) && in_array($iContractStatus, [0, 1, 2])) {

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iContractStatus,
                        'type'                  => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->updateStatus($aDataUpdate);
                }
            }
            echo $iContractId;
            exit();
        }
    }

    public function liquidationAction()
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

            $iContractId        = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iContractStatus    = 2;
            $sAct               = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($iContractId > 0) {
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'contract_id'       => $iContractId,
                );

                $infoData = $this->cpContractTable->getDataV2($aFilterData);
                if (isset($infoData['id']) && in_array($iContractStatus, [0, 1, 2])) {

                    // Check cong no
                    /*
                    $infoPartner = $this->cardPartnerTable->getData($infoData['card_partner_id']);
                    if (isset($infoPartner['partner_debt']) && $infoPartner['partner_debt'] < 0) {
                        echo -2;
                        exit();
                    }
                    */

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iContractStatus,
                        'type'                  => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->updateStatus($aDataUpdate);
                }
            }
            echo $iContractId;
            exit();
        }
    }
    
    public function confirmLiquidationAction()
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
            
            $iContractId            = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct                   = !empty($aPostData['act']) ? trim($aPostData['act']) : '';
            
            if ($iContractId > 0) {
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'contract_id'       => $iContractId,
                );
                
                $infoData = $this->cpContractTable->getDataV2($aFilterData);
                if ( isset($infoData['unblock_status']) && $infoData['unblock_status'] == 2 ) {
                    
                    $iContractStatus = 0;
                    if ($sAct == 'Yes') {
                        $iContractStatus = 3;
                        $infoPartner = $this->cardPartnerTable->getData($infoData['card_partner_id']);
                        if (isset($infoPartner['partner_debt']) && $infoPartner['partner_debt'] < 0) {
                            echo -2;
                            exit();
                        }
                    }
                    else {
                        $iContractStatus = 0;
                    }
                                         
                    
                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iContractStatus,
                        'type'                  => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->updateStatus($aDataUpdate);
                }
            }
            
            echo $iContractId;
            exit();
        }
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
            
            $iContractId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            if ($iContractId > 0) {
                $aFilter = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'contract_id'       => $iContractId,
                );
                $infoData = $this->cpContractTable->getDataV2($aFilter);
                
                if ( isset($infoData['active_status']) && $infoData['active_status'] == 0 ) {
                    $aDataUpdate = array(
                        'is_deleted'        => 1,
                        'deleted_at'        => date('Y-m-d H:i:s'),
                        'deleted_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->cpContractTable->update($iContractId, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $infoData['card_partner_id'],
                        'contract_id'           => $iContractId,
                        'partner_type'          => $infoData['partner_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'type'                  => 4,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->addLogAction($aLogData);
                }
            }
            echo $iContractId;
            exit();
        }
    }
    
    
    

    protected function updateCardPartner($iContractId)
    {
        $infoContract = $this->cpContractTable->getData($iContractId);
        if (isset($infoContract['card_partner_id']) && $infoContract['card_partner_id'] > 0) {
            if ($infoContract['card_type'] == 0) {
                $aDataUpdate = array(
                    'contract_code_postpaid'            => $infoContract['code'],
                    'balance'                           => $infoContract['balance'],
                    'partner_limit'                     => $infoContract['partner_limit'],
                    'discount_id'                       => $infoContract['discount_id'],
                    'province_id_postpaid_contract'     => $infoContract['province_id'],
                );
                $this->cardPartnerTable->update($infoContract['card_partner_id'], $aDataUpdate);
            } 
            elseif ($infoContract['card_type'] == 1) {
                $aDataUpdate = array(
                    'contract_code_prepaid'             => $infoContract['code'],
                    'province_id_prepaid_contract'      => $infoContract['province_id'],
                );
                $this->cardPartnerTable->update($infoContract['card_partner_id'], $aDataUpdate);
            }
        }
    }
    
}