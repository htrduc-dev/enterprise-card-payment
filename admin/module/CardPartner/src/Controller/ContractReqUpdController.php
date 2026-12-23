<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\ContractReqUpdTable;
use CardPartner\Form\ContractReqUpdForm;
use CardPartner\Model\CardPartnerContractTable;
use Setting\Model\AttachedFileTable;
use CardPartner\Export\CPContractExport;

class ContractReqUpdController extends AbstractActionController
{
    
    private $contractReqUpdTable;
    private $cpContractTable;
    private $attachedFileTable;
    
    public function __construct(
        ContractReqUpdTable $contractReqUpdTable,
        CardPartnerContractTable $cpContractTable,
        AttachedFileTable $attachedFileTable
        ) {
            $this->contractReqUpdTable         = $contractReqUpdTable;
            $this->cpContractTable             = $cpContractTable;
            $this->attachedFileTable           = $attachedFileTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'contract_code'         => $this->params()->fromQuery('contract_code', ''),
            'status'                => $this->params()->fromQuery('status', -1),
            'customer_code'         => $this->params()->fromQuery('customer_code'),
            'discount_id'           => $this->params()->fromQuery('discount_id', 0),
            'card_type'             => $this->params()->fromQuery('card_type', -1),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => $this->params()->fromQuery('act', 0),
        );
        
        $optionStatus     = $this->optionLocalStatus();
        
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->contractReqUpdTable->getList($infoAccount, $aFilter);
            $aOption = array(
                'optionStatus'          => $optionStatus,
                'optionDiscount'        => $optionDiscount,
            );
            
            $oCPContractExport = new CPContractExport();
            $oCPContractExport->reqUpdContract($aResult, $aOption);
            exit();
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->contractReqUpdTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionDiscount'            => $optionDiscount,
            'optionStatus'              => $optionStatus,
        ]);
    }
    
    public function addAction()
    {
        $infoAccount = $this->CurrentAccount();
        $sErrorMessage = '';
        
        $oForm = new ContractReqUpdForm();
        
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
                $aCheckData = $this->checkData($aData['contract_code']);
                
                if ( $aCheckData['error'] == 0 ) {
                    $infoContract = $aCheckData['data'];
                    
                    $aDataReqUpd = [
                        'created_by'        => $infoAccount->id,
                        'company_id'        => $infoAccount->company_id,
                        'province_id'       => $infoAccount->province_id,
                        'card_partner_id'   => $infoContract['card_partner_id'],
                        'contract_id'       => $infoContract['id'],
                        'is_upd_limit'      => 1,
                        'is_upd_balance'    => 1,
                        'is_upd_discount'   => 1,
                        'status'            => 0,
                        'contract_code'     => $aData['contract_code'],
                        'limit'             => $aData['limit'],
                        'balance'           => $aData['balance'],
                        'discount_id'       => $aData['discount_id'],
                        'notes'             => $aData['notes'],
                    ];
                    
                    $id = $this->contractReqUpdTable->add($aDataReqUpd);
                    if ( (int)$id > 0 ) {
                        $aDataFile = array(
                            'object_id'     => $id,
                            'object_table'  => 'contract_req_upd'
                        );
                        $this->CommonManageFile()->saveMulti($this->CurrentAccount(), $aDataFile);
                    }
                    return $this->redirect()->toRoute('card-partner/contract-req-upd');
                }
                else {
                    $sErrorMessage = $aCheckData['message'];
                }
                
            }
        }
        else {
            $sContractCode = $this->params()->fromQuery('contract_code', '');
            $oForm->get('contract_code')->setValue($sContractCode);
            
            if ( !empty($sContractCode) ) {
                $aCheckData = $this->checkData($sContractCode);
                if ( $aCheckData['error'] == 0 ) {
                    $infoContract = $aCheckData['data'];
                    $oForm->get('discount_id')->setValue($infoContract['discount_id']);
                    $oForm->get('limit')->setValue($infoContract['partner_limit']);
                    $oForm->get('balance')->setValue($infoContract['balance']);
                }
                else {
                    $sErrorMessage = $aCheckData['message'];
                }
            }
        }
        
        
        return new ViewModel([
            'oForm'                     => $oForm,
            'sErrorMessage'             => $sErrorMessage,
        ]);
    }
    
    
    public function editAction()
    {
        $infoAccount = $this->CurrentAccount();
        $sToken = $this->params()->fromQuery('token');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $infoAccount);
        if (!$bolPermission) {
            return $this->redirect()->toRoute('card-partner/contract-req-upd');
            exit();
        }
        
        
        $iDataId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterData = array(
            'company_id'        => $infoAccount->company_id,
            'province_id'       => $infoAccount->province_id,
            'data_id'           => $iDataId,
        );
        $infoData = $this->contractReqUpdTable->getDataV2($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card-partner/contract-req-upd');
            exit();
        }
        else {
            if ( $infoData['status'] != 0  ) {
                return $this->redirect()->toRoute('card-partner/contract-req-upd');
                exit();
            }
        }
        
        
        $sErrorMessage = '';
        $oForm = new ContractReqUpdForm();
        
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
                $aCheckData = $this->checkData($aData['contract_code'], $iDataId);
                
                if ( $aCheckData['error'] == 0 ) {
                    $infoContract = $aCheckData['data'];
                    
                    $aDataReqUpd = [
                        'card_partner_id'   => $infoContract['card_partner_id'],
                        'contract_id'       => $infoContract['id'],
                        'is_upd_limit'      => 1,
                        'is_upd_balance'    => 1,
                        'is_upd_discount'   => 1,
                        'status'            => 0,
                        'contract_code'     => $aData['contract_code'],
                        'limit'             => $aData['limit'],
                        'balance'           => $aData['balance'],
                        'discount_id'       => $aData['discount_id'],
                        'notes'             => $aData['notes'],
                    ];
                    
                    $this->contractReqUpdTable->update($iDataId, $aDataReqUpd);
                    return $this->redirect()->toRoute('card-partner/contract-req-upd');
                }
                else {
                    $sErrorMessage = $aCheckData['message'];
                }
                
            }
        }
        else {
            $sContractCode = $this->params()->fromQuery('contract_code', '');
            $oForm->get('contract_code')->setValue($sContractCode);
            
            if ( !empty($sContractCode) ) {
                $aCheckData = $this->checkData($sContractCode, $iDataId);
                if ( $aCheckData['error'] == 0 ) {
                    $infoContract = $aCheckData['data'];
                    $oForm->get('discount_id')->setValue($infoContract['discount_id']);
                    $oForm->get('limit')->setValue($infoContract['partner_limit']);
                    $oForm->get('balance')->setValue($infoContract['balance']);
                }
                else {
                    $sErrorMessage = $aCheckData['message'];
                }
            }
            else {
                $oForm->setData($infoData);
            }
        }
        
        
        
        return new ViewModel([
            'sToken'                => $sToken,
            'infoData'              => $infoData,
            'oForm'                 => $oForm,
            'sErrorMessage'         => $sErrorMessage,
        ]);
    }
    
    public function confirmUpdateStatusAction()
    {
        $infoAccount = $this->CurrentAccount();
        if ($this->getRequest()->isPost()) {
            
            $aPostData      = $this->params()->fromPost();
            $sTokenData     = !empty($aPostData['token_data']) ? trim($aPostData['token_data']) : '';
            $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
            $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $infoAccount);
            if (!$bolPermission) {
                echo -1;
                exit();
            }
            
            $iDataId        = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct           = !empty($aPostData['act']) ? trim($aPostData['act']) : '';
            
            if ($iDataId > 0) {
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'data_id'           => $iDataId,
                );
                
                $infoData = $this->contractReqUpdTable->getDataV2($aFilterData);
                if ( isset($infoData['status']) && $infoData['status'] == 0 ) {
                    
                    $iStatus = 0;
                    if ($sAct == 'Yes') {
                        $iStatus = 1;
                        $this->updateContract($iDataId);
                    }
                    elseif ($sAct == 'No') {
                        $iStatus = 2;
                    }
                    
                    $aDataUpdate = [
                        'status'        => $iStatus,
                        'handled_at'    => date('Y-m-d H:i:s'),
                        'handled_by'    => $infoAccount->id,
                        'notes'         => trim($aPostData['notes'])
                    ];
                    $this->contractReqUpdTable->update($iDataId, $aDataUpdate);
                }
            }
            
            echo $iDataId;
            exit();
        }
    }
    
    private function updateContract($iContractReqUpdId)
    {
        $infoAccount = $this->CurrentAccount();
        $infoDataReqUpd = $this->contractReqUpdTable->getData($iContractReqUpdId);
        if ( isset($infoDataReqUpd['contract_id']) && $infoDataReqUpd['contract_id'] > 0 ) {
            $aDataUpdate = [];
            if ( $infoDataReqUpd['is_upd_limit'] == 1 && $infoDataReqUpd['limit'] > 0 ) {
                $aDataUpdate['partner_limit'] = $infoDataReqUpd['limit'];
            }
            
            if ( $infoDataReqUpd['is_upd_balance'] == 1 && $infoDataReqUpd['balance'] > 0 ) {
                $aDataUpdate['balance'] = $infoDataReqUpd['balance'];
            }
            
            if ( $infoDataReqUpd['is_upd_discount'] == 1 && $infoDataReqUpd['discount_id'] > 0 ) {
                $aDataUpdate['discount_id'] = $infoDataReqUpd['discount_id'];
            }
            $this->cpContractTable->update($infoDataReqUpd['contract_id'], $aDataUpdate);
            
            //--- Update File
            $aFilterFile = array(
                'object_id'             => $infoDataReqUpd['id'],
                'object_table'          => 'contract_req_upd',
            );
            $aFile = $this->attachedFileTable->getList($infoAccount, $aFilterFile);
            
            if ( count($aFile) > 0 ) {
                foreach ($aFile as $item) {
                    $aInputFile = array(
                        'company_id'        => $item['company_id'],
                        'province_id'       => $item['province_id'],
                        'created_by'        => $item['id'],
                        'status'            => $item['status'],
                        'caption'           => $item['caption'],
                        'source'            => $item['source'],
                        'type'              => $item['type'],
                        'size'              => $item['size'],
                        'object_id'         => $infoDataReqUpd['contract_id'],
                        'object_table'      => 'card_partner_contract',
                        'session_id'        => session_id(),
                    );
                    $this->attachedFileTable->add($aInputFile);
                }
            }
            
        }
    }
    
    protected function checkData($sContractCode, $iDataId = 0)
    {
        $aResult = [
            'error'     => 0,
            'message'   => '',
            'data'      => []
        ];
        
        $sErrorMessage = '';
        $infoAccount = $this->CurrentAccount();
        $infoContract = $this->cpContractTable->checkDataV3($infoAccount, ['contract_code' => $sContractCode]);
        if ( isset($infoContract['id']) ) {
            $aFilterReqUpd = [
                'contract_id'   => $infoContract['id'],
                'status'        => 0,
                'data_id'       => $iDataId
            ];
            $infoReqUpd = $this->contractReqUpdTable->checkDataV3($infoAccount, $aFilterReqUpd);
            if ( isset($infoReqUpd['id']) ) {
                $aResult['error'] = 1;
                $aResult['message'] = 'Thông tin hợp đồng đang ở trạng thái chờ duyệt';
            }
            else {                
                $aResult['data'] = $infoContract;
            }
        }
        else {
            $aResult['error'] = 1;
            $aResult['message'] = 'Không tìm thấy thông tin hợp đồng';
        }
        
        return $aResult;
    }
    
    protected function optionLocalStatus()
    {
        return [
            '0' => 'Khởi tạo',
            '1' => 'Đã duyệt',
            '2' => 'Từ chối',
        ];
    }
}

