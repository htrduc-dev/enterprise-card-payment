<?php

namespace Voucher\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Voucher\Model\VoucherCampaignTable;
use Laminas\View\Model\ViewModel;
use Voucher\Model\VoucherTable;
use Laminas\View\Model\JsonModel;

class CampaignController extends AbstractActionController
{
    private $voucherTable;
    private $voucherCampaignTable;

    public function __construct(VoucherTable $voucherTable, VoucherCampaignTable $voucherCampaignTable)
    {
        $this->voucherTable             = $voucherTable;
        $this->voucherCampaignTable     = $voucherCampaignTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'          => $this->params()->fromQuery('name'),
            'status'        => $this->params()->fromQuery('status', -1),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherCampaignTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionStatus = $this->StatusOption()->optionVoucherCampaignStatus();

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionStatus'      => $optionStatus,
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
                    'voucher_campaign_id'   => $id,
                );

                $infoData = $this->voucherCampaignTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 0) {

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'campaign_id'           => $id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => 2,
                    );
                    $iLogId = $this->voucherCampaignTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->voucherCampaignTable->updateStatus($aDataUpdate);
                    }
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'           => $this->params()->fromQuery('name'),
            'status'         => 0,
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherCampaignTable->getListPendingV2($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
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
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'voucher_campaign_id'   => $id,
                );

                $infoData = $this->voucherCampaignTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 2) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 3;
                    else                        $iStatus = 0;

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'campaign_id'           => $id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => $iStatus,
                    );
                    $iLogId = $this->voucherCampaignTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->voucherCampaignTable->updateStatus($aDataUpdate);
                    }
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'           => $this->params()->fromQuery('name'),
            'status'         => 2,
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherCampaignTable->getListPendingV2($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
        ]);
    }


    public function statusExpertiseAction()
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
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'voucher_campaign_id'   => $id,
                );

                $infoData = $this->voucherCampaignTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 3) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'campaign_id'           => $id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => $iStatus,
                    );
                    $iLogId = $this->voucherCampaignTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->voucherCampaignTable->updateStatus($aDataUpdate);
                    }
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'           => $this->params()->fromQuery('name'),
            'status'         => 3,
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherCampaignTable->getListPendingV2($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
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

            $iCampaignId   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($iCampaignId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'voucher_campaign_id'   => $iCampaignId,
                );

                $infoData = $this->voucherCampaignTable->getDataV2($aFilter);
                if (isset($infoData['id'])) {
                    $aDataUpdate = array(
                        'unblock_voucher' => 0
                    );
                    $this->voucherTable->updateByCampaign($iCampaignId, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'campaign_id'           => $iCampaignId,
                        'action_type'           => 2,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->voucherTable->addLogAction($aLogData);
                }
            }
            echo $iCampaignId;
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

            $iCampaignId   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($iCampaignId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'voucher_campaign_id'   => $iCampaignId,
                );

                $infoData = $this->voucherCampaignTable->getDataV2($aFilter);
                if (isset($infoData['id'])) {
                    $aDataUpdate = array(
                        'unblock_voucher' => 1
                    );
                    $this->voucherTable->updateByCampaign($iCampaignId, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'campaign_id'           => $iCampaignId,
                        'action_type'           => 1,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->voucherTable->addLogAction($aLogData);
                }
            }
            echo $iCampaignId;
            exit();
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
            $aResult = $this->voucherCampaignTable->searchSelect($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }
}