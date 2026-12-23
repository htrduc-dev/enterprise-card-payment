<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Form\CardPartnerAddForm;
use CardPartner\Form\CardPartnerEditForm;
use CardPartner\Form\CardPartnerChangePassForm;
use Laminas\Crypt\Password\Bcrypt;

class PersonalController extends AbstractActionController
{
    private $cardPartnerTable;
    private $_type = 'personal';
    
    public function __construct(CardPartnerTable $cardPartnerTable)
    {
        $this->cardPartnerTable = $cardPartnerTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                      => $this->params()->fromQuery('name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'status'                    => $this->params()->fromQuery('status', -1),
            'personal_type'             => 'personal',
        );
        
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cardPartnerTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionStatus = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPersionalType'       => $this->optionPersionalType(),
            'optionStatus'              => $optionStatus,
        ]);
        
        return new ViewModel();
    }
    
    
    public function statusCreationAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['partner_id']) ? (int)$aPostData['partner_id'] : 0;
            
            if ( $id > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );
                
                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if ( isset($infoData['status']) && $infoData['status'] == 0 ) {
                    $aDataUpdate = array(
                        'status' => 2
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'personal_type'         => $infoData['personal_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => 0,
                        'status_step_new'       => 2,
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
            'status'                    => 0,
            'personal_type'             => $this->_type,
        );
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cardPartnerTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionStatus = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPersionalType'       => $this->optionPersionalType(),
            'optionStatus'              => $optionStatus,
        ]);
        
        return new ViewModel();
    }
    
    
    public function statusCensorAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['partner_id']) ? (int)$aPostData['partner_id'] : 0;
            
            if ( $id > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );
                
                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if ( isset($infoData['status']) && $infoData['status'] == 2 ) {
                    $aDataUpdate = array(
                        'status' => 3
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'personal_type'         => $infoData['personal_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => 2,
                        'status_step_new'       => 3,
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
            'status'                    => 2,
            'personal_type'             => $this->_type,
        );
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cardPartnerTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionStatus = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPersionalType'       => $this->optionPersionalType(),
            'optionStatus'              => $optionStatus,
        ]);
        
        return new ViewModel();
    }
    
    
    public function statusExpertiseAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['partner_id']) ? (int)$aPostData['partner_id'] : 0;
            
            if ( $id > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );
                
                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if ( isset($infoData['status']) && $infoData['status'] == 3 ) {
                    $aDataUpdate = array(
                        'status' => 1
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'personal_type'         => $infoData['personal_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => 3,
                        'status_step_new'       => 1,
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
            'personal_type'             => $this->_type,
        );
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cardPartnerTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionStatus = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPersionalType'       => $this->optionPersionalType(),
            'optionStatus'              => $optionStatus,
        ]);
        
        return new ViewModel();
    }
    
    
    public function viewAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            
            $id = isset($aPostData['card_partner_id']) ? (int)$aPostData['card_partner_id'] : 0;
            $aFilter = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'province_id'           => $this->CurrentAccount()->province_id,
                'card_partner_id'       => $id,
            );
            
            $infoData = $this->cardPartnerTable->getDataV2($aFilter);
            if ( !isset($infoData['id']) ) {
                echo -1; exit();
            }
            
            $viewModel = new ViewModel();
            $viewModel->setVariables(array(
                'infoData'                  => $infoData,
                'optionPersionalType'       => $this->optionPersionalType(),
            ));
            $viewModel->setTerminal(true);
            return $viewModel;
        }
        exit();
    }
    
    public function addAction()
    {
        $infoData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $oForm = new CardPartnerAddForm($this->cardPartnerTable, $infoData);
        
        $optionPersionalType = $this->optionPersionalType();
        $oForm->get('personal_type')->setValueOptions($optionPersionalType);
        
        $aFilterAgency = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionAgency = $this->cardPartnerTable->optionAgency($aFilterAgency);
        $oForm->get('agency_followup')->setValueOptions($optionAgency);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
                );
            
            $oForm->setData($aPostData);
            
            if ($oForm->isValid()) {
                
                $aData = $oForm->getData();
                
                $aData['agency_id']     = $this->CurrentAccount()->id;
                $aData['company_id']    = $this->CurrentAccount()->company_id;
                $aData['province_id']   = $this->CurrentAccount()->province_id;
                
                $aData['invoice_tax_code']  = $aData['tax_code'];
                $aData['invoice_address']   = $aData['address'];
                
                $bcrypt = new Bcrypt();
                $passwordHash = $bcrypt->create($aData['partner_pass']);
                $aData['partner_pass'] = $passwordHash;
                
                if ( !empty($aData['attached_file']['tmp_name']) ) {
                    $srcFile = $aData['attached_file']['tmp_name'];
                    $aData['attached_file'] = $this->copyFile($srcFile);
                }
                else {
                    unset($aData['attached_file']);
                }
                
                $aData['create_date'] = date("Y-m-d H:i:s");
                $aData['modidate'] = date("Y-m-d H:i:s");
                
                unset($aData['confirm_password']);
                unset($aData['csrf']);
                
                if ( empty($aData['date_sign']) ) unset($aData['date_sign']);
                if ( empty($aData['date_expire']) ) unset($aData['date_expire']);
                if ( empty($aData['date_kyquy']) ) unset($aData['date_kyquy']);
                if ( empty($aData['date_pay_kyquy']) ) unset($aData['date_pay_kyquy']);
                
                $aData['card_partner_id'] = $this->cardPartnerTable->add($aData);
                if ( (int)$aData['card_partner_id'] > 0 ) {
                    $sCode = $this->CommonFunction()->generatePartnerCode($aData);
                    if ( !empty($sCode) ) {
                        $this->cardPartnerTable->update($aData['card_partner_id'], ['customer_code' => $sCode]);
                    }
                }
                
                return $this->redirect()->toRoute('card-partner/personal');
            }
        }
        
        return new ViewModel([
            'oForm' => $oForm,
        ]);
    }
    
    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'card_partner_id'   => $id,
        );
        $infoData = $this->cardPartnerTable->getDataV2($aFilterData);
        if ( !isset($infoData['id']) ) {
            return $this->redirect()->toRoute('card-partner/personal');
            exit();
        }
        
        $oForm = new CardPartnerEditForm($this->cardPartnerTable, $infoData);
        
        $optionPersionalType = $this->optionPersionalType();
        $oForm->get('personal_type')->setValueOptions($optionPersionalType);
        
        $aFilterAgency = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionAgency = $this->cardPartnerTable->optionAgency($aFilterAgency);
        $oForm->get('agency_followup')->setValueOptions($optionAgency);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
                );
            $oForm->setData($aPostData);
            
            if ($oForm->isValid()) {
                
                $aData = $oForm->getData();
                
                if ( !empty($aData['attached_file']['tmp_name']) ) {
                    $srcFile = $aData['attached_file']['tmp_name'];
                    $aData['attached_file'] = $this->copyFile($srcFile);
                }
                else {
                    unset($aData['attached_file']);
                }
                
                $aData['modidate'] = date("Y-m-d H:i:s");
                unset($aData['csrf']);
                
                if ( empty($aData['date_sign']) )       unset($aData['date_sign']);
                if ( empty($aData['date_expire']) )     unset($aData['date_expire']);
                if ( empty($aData['date_kyquy']) )      unset($aData['date_kyquy']);
                if ( empty($aData['date_pay_kyquy']) )  unset($aData['date_pay_kyquy']);
                
                $this->cardPartnerTable->update($id, $aData);
                return $this->redirect()->toRoute('card-partner/personal');
                
            }
        }
        
        $oForm->setData($infoData);
        
        return new ViewModel([
            'infoData'      => $infoData,
            'oForm'         => $oForm
        ]);
    }
    
    public function changePasswordAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        
        $oForm = new CardPartnerChangePassForm();
        
        if ($this->getRequest()->isPost()) {
            $aData = $this->params()->fromPost();
            $oForm->setData($aData);
            
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                
                
                $bcrypt = new Bcrypt();
                $passwordHash = $bcrypt->create($aData['new_password']);
                $aData['partner_pass'] = $passwordHash;
                
                $aData['modidate'] = date("Y-m-d H:i:s");
                unset($aData['new_password']);
                unset($aData['confirm_password']);
                unset($aData['csrf']);
                
                $this->cardPartnerTable->update($id, $aData);
                return $this->redirect()->toUrl('/card-partner/personal');
            }
        }
        
        return new ViewModel([
            'oForm' => $oForm
        ]);
    }
    
    public function updateStatusAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';
            
            if ( $sAct == 'show' ) {
                $id = isset($aPostData['card_partner_id']) ? (int)$aPostData['card_partner_id'] : 0;
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );
                
                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if ( !isset($infoData['id']) ) {
                    echo -1; exit();
                }
                
                $optionStatusStep = $this->optionStatusStep();
                if ( $this->CurrentAccount()->headquarter != 1 ) {
                    unset($optionStatusStep[2]);
                }
                
                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoData'          => $infoData,
                    'optionStatusStep'  => $optionStatusStep,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            }
            elseif ( $sAct == 'update' ) {
                
                $id = isset($aPostData['card_partner_id']) ? (int)$aPostData['card_partner_id'] : 0;
                $iStatusStep = (int)$aPostData['status_step'];
                $sNotes = trim($aPostData['notes']);
                
                if ( $id > 0 ) {
                    $aData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'status_step'           => $iStatusStep,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => $sNotes
                    );
                    $this->cardPartnerTable->updateStatus($aData);
                }
                echo $id;
            }
        }
        
        exit();
        
        /*
         $oRequest = $this->getRequest();
         
         if ($oRequest->isPost()) {
         $aData      = $oRequest->getPost()->toArray();
         $id         = isset($aData['id']) ? (int)$aData['id'] : 0;
         
         $aFilter = array(
         'company_id'        => $this->CurrentAccount()->company_id,
         'province_id'       => $this->CurrentAccount()->province_id,
         'id'                => $id,
         );
         $infoData = $this->cardPartnerTable->getDataV2($id);
         
         if ( isset($infoData['id']) ) {
         $iStatus = $infoData['status'];
         if ($iStatus == 1) {
         $aUpdateData = array('status' => 0);
         } else {
         $aUpdateData = array('status' => 1);
         }
         
         $aUpdateData['modidate'] = date("Y-m-d H:i:s");
         $this->cardPartnerTable->update($id, $aUpdateData);
         }
         echo $id;
         }
         exit();
         */
    }
    
    protected function optionPersionalType()
    {
        return [
            '2' => 'Cá nhân',
            '3' => 'Khách VIP'
        ];
    }
    
    protected function optionStatusStep()
    {
        return [
            '0' => 'Chờ duyệt',
            '1' => 'Đơn vị duyệt',
            '2' => 'Headquarter duyệt',
            '-1' => 'Từ chối',
        ];
    }
    
    protected function copyFile($srcFile)
    {
        $sFileName = basename($srcFile);
        $sResult = '/contract/' . date("Y") .'/'. date("m") .'/'. $sFileName;
        
        $sPath = $_SERVER['DOCUMENT_ROOT'] . '/uploads/contract/' . date("Y") . '/' . date("m");
        if (!is_dir($sPath)) {
            @mkdir($sPath, 0777, true);
        }
        
        $dstFile = $sPath .'/'. $sFileName;
        if ( copy($srcFile, $dstFile) ) {
            unlink($srcFile);
            return $sResult;
        }
        else {
            return '';
        }
        
    }
}

