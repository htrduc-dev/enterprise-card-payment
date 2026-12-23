<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use HeadOffice\Model\HOCardPartnerTable;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOCardPartnerContractTable;
use CardPartner\Form\CPContractEditForm;
use CardPartner\Model\CardPartnerFileTable;
use CardPartner\Model\CPActionLogTable;
use HeadOffice\Export\CardPartnerExport;
use HeadOffice\Model\HOCardInfoTable;

class CardPartnerContractController extends AbstractActionController
{
    private $aGlobalConfig;
    private $hoCardPartnerTable;
    private $hoCPContractTable;
    private $hoCardInfoTable;
    private $cpFileTable;
    private $cpActionLogTable;

    public function __construct(
        $aGlobalConfig,
        HOCardPartnerTable $hoCardPartnerTable,
        HOCardPartnerContractTable $hoCPContractTable,
        HOCardInfoTable $hoCardInfoTable,
        CardPartnerFileTable $cpFileTable,
        CPActionLogTable $cpActionLogTable
    ) {
        $this->aGlobalConfig        = $aGlobalConfig;
        $this->hoCardPartnerTable   = $hoCardPartnerTable;
        $this->hoCPContractTable    = $hoCPContractTable;
        $this->hoCardInfoTable      = $hoCardInfoTable;
        $this->cpFileTable          = $cpFileTable;
        $this->cpActionLogTable     = $cpActionLogTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => $this->params()->fromQuery('province_id', 0),
            'contract_code'             => $this->params()->fromQuery('contract_code'),
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'discount_id'               => $this->params()->fromQuery('discount_id', 0),
            'card_type'                 => $this->params()->fromQuery('card_type', 0),
            'active_status'             => $this->params()->fromQuery('active_status', -1),
            'unblock_status'            => $this->params()->fromQuery('unblock_status', -1),
            'from-date'                 => $this->params()->fromQuery('from-date', ''),
            'to-date'                   => $this->params()->fromQuery('to-date', ''),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $optionProvince = $this->CommonOption()->optionProvince();
        $optionActiveStatus     = $this->StatusOption()->optionCPContractStatus();
        $optionUnblockStatus    = $this->CommonOption()->optionUnblockStatusContract();
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->hoCPContractTable->getList($infoAccount, $aFilter);
            
            $aOption = array(
                'filter'                    => $aFilter,
                'optionProvince'            => $optionProvince,
                'optionDiscount'            => $optionDiscount,
                'optionActiveStatus'        => $optionActiveStatus,
                'optionUnblockStatus'       => $optionUnblockStatus,
            );
            
            $oCardPartnerExport = new CardPartnerExport();
            $oCardPartnerExport->exportContract($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->hoCPContractTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionProvince'            => $optionProvince,
            'optionActiveStatus'        => $optionActiveStatus,
            'optionUnblockStatus'       => $optionUnblockStatus,
        ]);
    }

    public function viewAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();

            $id = isset($aPostData['contract_id']) ? (int)$aPostData['contract_id'] : 0;
            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'contract_id'       => $id,
            );
            $infoData = $this->hoCPContractTable->getDataView($aFilterData);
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

    public function logAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();

            $iCardPartnerId = isset($aPostData['card_partner_id']) ? (int)$aPostData['card_partner_id'] : 0;
            $iContractId = isset($aPostData['contract_id']) ? (int)$aPostData['contract_id'] : 0;
            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'card_partner_id'   => $iCardPartnerId,
                'contract_id'       => $iContractId,
                //'type'              => 1
            );
            $aResult = $this->cpActionLogTable->getListLog($aFilterData);

            $optionActiveStatus     = $this->StatusOption()->optionCPContractStatus();
            $optionUnblockStatus    = $this->CommonOption()->optionUnblockStatusContract();

            $viewModel = new ViewModel();
            $viewModel->setVariables(array(
                'aResult'                   => $aResult,
                'optionActiveStatus'        => $optionActiveStatus,
                'optionUnblockStatus'       => $optionUnblockStatus,
            ));
            $viewModel->setTerminal(true);
            return $viewModel;
        }
        exit();
    }

    public function editAction()
    {
        $sToken = $this->params()->fromQuery('token');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            return $this->redirect()->toRoute('head-office/card-partner-contract');
            exit();
        }

        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'contract_id'       => $id,
        );
        $infoData = $this->hoCPContractTable->getDataV2($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('head-office/card-partner-contract');
            exit();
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

                $this->hoCPContractTable->update($id, $aData);

                if (isset($infoData['card_partner_id']) && $infoData['card_partner_id'] > 0) {
                    $this->updateCardPartner($id);
                }
                return $this->redirect()->toRoute('head-office/card-partner-contract');
            }
        }

        $infoCardPartner = $this->hoCardPartnerTable->getData($infoData['card_partner_id']);

        $oForm->setData($infoData);
        return new ViewModel([
            'infoData'              => $infoData,
            'infoCardPartner'       => $infoCardPartner,
            'oForm'                 => $oForm,
        ]);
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
                    'contract_id'       => $iContractId,
                );

                $infoData = $this->hoCPContractTable->getDataV2($aFilterData);
                if ( isset($infoData['unblock_status']) && $infoData['unblock_status'] == 2 ) {
                    
                    $iContractStatus = 0;
                    if ($sAct == 'Yes')         $iContractStatus = 3;
                    else                        $iContractStatus = 0;

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iContractStatus,
                        'type'                  => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->hoCPContractTable->updateStatus($aDataUpdate);
                }
            }

            echo $iContractId;
            exit();
        }
    }

    public function confirmExpertiseAction()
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

            $id         = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iStatus    = isset($aPostData['status']) ? (int)$aPostData['status'] : 0;
            $sAct       = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'contract_id'           => $id,
                );

                $infoData = $this->hoCPContractTable->getDataV4($aFilter);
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
            } 
            elseif ($sAct == 'update') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'contract_id'           => $id,
                );

                $infoData = $this->hoCPContractTable->getDataV2($aFilter);
                if ( isset($infoData['active_status']) && $infoData['active_status'] == 3 ) {

                    $aDataUpdate = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'contract_id'           => $infoData['id'],
                        'status_new'            => $iStatus,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->hoCPContractTable->updateStatus($aDataUpdate);
                    
                    if ( $iStatus == 1 ) {
                        $iCardPartnerId = (int)$infoData['card_partner_id'];
                        $infoCardPartner = $this->hoCardPartnerTable->getData($iCardPartnerId);
                        if ( isset($infoCardPartner->id) ) {
                            if ( empty($infoCardPartner->partner_pass) ) {
                                $this->CommonFunction()->sendMailCardPartnerLogin($iCardPartnerId);
                            }
                        }
                    }
                    
                }
            }


            echo $id;
            exit();
        }
    }
    
    public function updateNumberCardAction()
    {
        $iCardPartnerId     = 9389;
        $iCardBatchId       = 0;
        $iCardType          = 0;
        
        if ( $this->CurrentAccount()->id == 1 ) {
            /*
            $aFilter = [
                'company_id'        => $this->CurrentAccount()->company_id,
                'card_partner_id'   => $iCardPartnerId,
                'card_batch_id'     => $iCardBatchId,
                'card_type'         => $iCardType
            ];
            $this->hoCardInfoTable->updateNumberCard($aFilter);
            */
            
            /*
            $id = 2;
            $aData = array(
                'code' => 'HDTT000188-Huy'
            );
            $this->hoCPContractTable->update($id, $aData);
            */
            
            echo "Finish";
        }
        else {
            echo "Fail";
        }
        
        exit();
    }

    protected function updateCardPartner($iContractId)
    {
        $infoContract = $this->hoCPContractTable->getData($iContractId);
        if (isset($infoContract['card_partner_id']) && $infoContract['card_partner_id'] > 0) {
            if ($infoContract['card_type'] == 0) {
                $aDataUpdate = array(
                    'contract_code_postpaid'        => $infoContract['code'],
                    'balance'                       => $infoContract['balance'],
                    'partner_limit'                 => $infoContract['partner_limit'],
                    'discount_id'                   => $infoContract['discount_id'],
                );
                $this->hoCardPartnerTable->update($infoContract['card_partner_id'], $aDataUpdate);
            } elseif ($infoContract['card_type'] == 1) {
                $aDataUpdate = array(
                    'contract_code_prepaid'        => $infoContract['code'],
                );
                $this->hoCardPartnerTable->update($infoContract['card_partner_id'], $aDataUpdate);
            }
        }
    }
}