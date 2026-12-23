<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\LogChangeSaleCodeTable;
use CardPartner\Form\ChangeSaleCodeForm;
use CardPartner\Form\ChangeSaleCodeFileForm;
use CardPartner\Model\CardPartnerContractTable;
use Laminas\Session\Container;

class ChangeSaleCodeController extends AbstractActionController
{
    
    private $cpContractTable;
    private $logChangeSaleCodeTable;
    
    public function __construct(CardPartnerContractTable $cpContractTable, LogChangeSaleCodeTable $logChangeSaleCodeTable) 
    {
        $this->cpContractTable          = $cpContractTable;
        $this->logChangeSaleCodeTable   = $logChangeSaleCodeTable;
    }
    
    public function indexAction()
    {
        $oForm = new ChangeSaleCodeForm();
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'is_sale'           => 1,
            'all_status'        => 1,
        );
        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        $oForm->get('from_agency_id')->setValueOptions($optionAgency);
        
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'is_sale'           => 1,
        );
        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        $oForm->get('to_agency_id')->setValueOptions($optionAgency);
        
        
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
                );
            $oForm->setData($aPostData);
            
            if ($oForm->isValid()) {
                
                $aData = $oForm->getData();
                
                $aDataInput = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'from_agency_id'    => $aData['from_agency_id'],
                    'to_agency_id'      => $aData['to_agency_id'],
                    'type'              => $aData['type'],
                    'contract_code'     => '',
                    'file'              => '',
                    'note'              => $aData['note'],
                    'table_list'        => 'card_partner_contract, card_info',
                    'created_by'        => $this->CurrentAccount()->id,
                );
                
                if ( $aData['type'] == 0 ) {
                    
                    $this->logChangeSaleCodeTable->add($aDataInput);
                    $this->flashMessenger()->addSuccessMessage('Dữ liệu đã cập nhật thành công');
                    
                }
                elseif ( $aData['type'] == 1 ) {
                    
                    if ( !empty($aData['attached_file']['tmp_name']) ) {
                        $srcFile = $aData['attached_file']['tmp_name'];
                        $aDataInput['file'] = $this->copyFile($srcFile);
                        
                        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                        $reader->setReadDataOnly(true);
                        
                        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $aDataInput['file'];
                        $spreadsheet = $reader->load($srcFile);
                        $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
                        
                        $iTotal                 = count($aDataSheet);
                        $iTotalValidData        = 0;
                        foreach ($aDataSheet as $index => $item) {
                            
                            $sContractCode = trim($item[1]);
                            if ( !empty($sContractCode) ) {
                                $sContractCode      = strip_tags($sContractCode);
                                $sContractCode      = mb_strtoupper($sContractCode, 'UTF-8');
                                $aDataInput['contract_code'] = $sContractCode;
                            }
                            
                            $this->logChangeSaleCodeTable->add($aDataInput);
                        }
                    }
                    $this->flashMessenger()->addSuccessMessage('Dữ liệu đã cập nhật thành công');
                    
                }
                
                return $this->redirect()->toUrl('/card-partner/contract/change-sale-code');
            }
            else {
                /*
                 $aError = $oForm->getMessages();
                 echo "<pre>";
                 print_r($aError);
                 echo "</pre>";
                 */
                
                /*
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
                 */
            }
            
        }
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
    
    public function changeAllAction()
    {
        $oForm = new ChangeSaleCodeForm();
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'is_sale'           => 1,
            'all_status'        => 1,
        );
        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        $oForm->get('from_agency_id')->setValueOptions($optionAgency);
        
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'is_sale'           => 1,
        );
        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        $oForm->get('to_agency_id')->setValueOptions($optionAgency);
        
        
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                
                $aData = $oForm->getData();
                
                $aDataInput = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'from_agency_id'    => $aData['from_agency_id'],
                    'to_agency_id'      => $aData['to_agency_id'],
                    'type'              => 0,
                    'contract_code'     => '',
                    'file'              => '',
                    'note'              => $aData['note'],
                    'table_list'        => 'card_partner_contract, card_info',
                    'created_by'        => $this->CurrentAccount()->id,
                );
                
                $this->logChangeSaleCodeTable->add($aDataInput);
                $this->flashMessenger()->addSuccessMessage('Dữ liệu đã cập nhật thành công');
                
                return $this->redirect()->toUrl('/card-partner/change-sale-code/change-all');
            }
            else {
                /*
                 $aError = $oForm->getMessages();
                 echo "<pre>";
                 print_r($aError);
                 echo "</pre>";
                 */
                
                /*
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
                 */
            }
            
        }
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
    
    
    public function changeByFileAction()
    {
        
        $aResultUpload = [];
        $sessionContainerUpload = new Container('saleCodeUpload');
        
        $oForm = new ChangeSaleCodeFileForm();
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'is_sale'           => 1,
            'all_status'        => 1,
        );
        $optionFromAgency = $this->CommonOption()->optionAgency($aFilterOption);
        $oForm->get('from_agency_id')->setValueOptions($optionFromAgency);
        
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'is_sale'           => 1,
        );
        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        $oForm->get('to_agency_id')->setValueOptions($optionAgency);
        
        
        
        if ( $this->getRequest()->isPost() ) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';
            
            /*
            $oForm->setData($aPostData);
            if ($oForm->isValid()) {
                
                $aData = $oForm->getData();
                
                $aDataInput = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,
                    'from_agency_id'    => $aData['from_agency_id'],
                    'to_agency_id'      => $aData['to_agency_id'],
                    'type'              => 1,
                    'contract_code'     => '',
                    'file'              => '',
                    'note'              => $aData['note'],
                    'table_list'        => 'card_partner_contract, card_info',
                    'created_by'        => $this->CurrentAccount()->id,
                );
                
               
                    
                if ( !empty($aData['attached_file']['tmp_name']) ) {
                    $srcFile = $aData['attached_file']['tmp_name'];
                    $aDataInput['file'] = $this->copyFile($srcFile);
                    
                    $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                    $reader->setReadDataOnly(true);
                    
                    $srcFile = $_SERVER['DOCUMENT_ROOT'] . $aDataInput['file'];
                    $spreadsheet = $reader->load($srcFile);
                    $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
                    
                    $iTotal                 = count($aDataSheet);
                    $iTotalValidData        = 0;
                    foreach ($aDataSheet as $index => $item) {
                        
                        $sContractCode = trim($item[1]);
                        if ( !empty($sContractCode) ) {
                            $sContractCode      = strip_tags($sContractCode);
                            $sContractCode      = mb_strtoupper($sContractCode, 'UTF-8');
                            $aDataInput['contract_code'] = $sContractCode;
                        }
                        
                        $this->logChangeSaleCodeTable->add($aDataInput);
                    }
                }
                $this->flashMessenger()->addSuccessMessage('Dữ liệu đã cập nhật thành công');
                    
                return $this->redirect()->toUrl('/card-partner/contract/change-sale-code');
            }
            */
            
            if ( $sAct == 'upload' ) {
                $oForm->setData($aPostData);
                if ( $oForm->isValid() ) {
                    $aData = $oForm->getData();
                    
                    $aDataInput = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'from_agency_id'    => $aData['from_agency_id'],
                        'to_agency_id'      => $aData['to_agency_id'],
                        'type'              => 1,
                        'contract_code'     => '',
                        'file'              => '',
                        'note'              => $aData['note'],
                        'table_list'        => 'card_partner_contract, card_info',
                        'created_by'        => $this->CurrentAccount()->id,
                    );
                    
                    $aDataSessionContainer = [];
                    if ( !empty($aData['attached_file']['tmp_name']) ) {
                        $srcFile = $aData['attached_file']['tmp_name'];
                        $aDataInput['file'] = $this->copyFile($srcFile);
                        
                        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                        $reader->setReadDataOnly(true);
                        
                        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $aDataInput['file'];
                        $spreadsheet = $reader->load($srcFile);
                        $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
                        
                        $iTotal                 = count($aDataSheet);
                        $iTotalValidData        = 0;
                        $aResultUploadData      = [];
                        foreach ($aDataSheet as $index => $item) {
                            
                            $sContractCode = trim($item[1]);
                            if ( !empty($sContractCode) ) {
                                $sContractCode      = strip_tags($sContractCode);
                                $sContractCode      = mb_strtoupper($sContractCode, 'UTF-8');
                                $aDataInput['contract_code'] = $sContractCode;
                                
                                
                                $aFilterContract = [
                                    'company_id'        => $aDataInput['company_id'],
                                    'agency_followup'   => $aDataInput['from_agency_id'],
                                    'contract_code'     => $aDataInput['contract_code']
                                ];
                                $infoDataContract = $this->cpContractTable->checkDataV2($aFilterContract);
                                if ( isset($infoDataContract['id']) ) {
                                    $iTotalValidData++;
                                    $aDataSessionContainer[] = $aDataInput;
                                    $item['valid_data'] = 1;
                                }
                                else {
                                    $item['valid_data'] = 0;
                                }
                                
                                $aResultUploadData[] = $item;
                            }
                            
                           // $this->logChangeSaleCodeTable->add($aDataInput);
                        }
                        
                        $aResultUpload = [
                            'total'             => $iTotal,
                            'total_valid_data'  => $iTotalValidData,
                            'data'              => $aResultUploadData,
                        ];
                        $sessionContainerUpload->dataUpload = $aDataSessionContainer;
                    }
                   
                    
                    /*
                    $id = $this->importFileTable->add($aDataFile);
                    if ( $id > 0 ) {
                        $this->readFileCreation($id);
                        $infoImportFile = $this->importFileTable->getData($id);
                    }
                    */
                }
            }
            elseif ( $sAct == 'confirm' ) {
                $aDataUpload = $sessionContainerUpload->dataUpload;
                if ( count($aDataUpload) > 0 ) {
                    foreach ($aDataUpload as $item) {
                        $this->logChangeSaleCodeTable->add($item);
                    }
                    
                    $sessionContainerUpload->dataUpload = null;
                }
                echo 1;
                exit();
            }
           
        }
        
        
        $sFromAgencyName = '';
        $iFromAgencyId = $oForm->get('from_agency_id')->getValue();
        if ( isset($optionFromAgency[$iFromAgencyId]) ) {
            $sFromAgencyName = $optionAgency[$iFromAgencyId];
        }
        
        
        return new ViewModel([
            'oForm'                 => $oForm,
            'aResultUpload'         => $aResultUpload,
            'sFromAgencyName'       => $sFromAgencyName,
        ]);
    }
    
    
    protected function optionLocalType()
    {
        return [
            '0' => 'Chuyển tất cả',
            '1' => 'Chuyển dữ liệu theo file',
        ];
    }
    
    protected function copyFile($srcFile)
    {
        $sRequestUri = '/data-file/' . date("Y") .'/'. date("m");
        
        $sFileName = basename($srcFile);
        $sResult = $sRequestUri .'/'. $sFileName;
        
        $sPath = $_SERVER['DOCUMENT_ROOT'] . $sRequestUri;
        if (!is_dir($sPath)) {
            @mkdir($sPath, 0777, true);
        }
        
        $sDestinationFilename = $sPath .'/'. $sFileName;
        if ( copy($srcFile, $sDestinationFilename) ) {
            @unlink($srcFile);
        }
        
        return $sResult;
    }
    
    protected function readFile($aDataInput)
    {
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        
        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $aDataInput['file'];
        $spreadsheet = $reader->load($srcFile);
        $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
        
        $iTotal                 = count($aDataSheet);
        $iTotalValidData        = 0;
        foreach ($aDataSheet as $index => $item) {
            
            $sContractCode = trim($item[1]);
            if ( !empty($sContractCode) ) {
                $sContractCode      = strip_tags($sContractCode);
                $sContractCode      = mb_strtoupper($sContractCode, 'UTF-8');
                $aDataInput['contract_code'] = $sContractCode;
            }
            
            //$this->logChangeSaleCodeTable->add($aDataInput);
        }
        
        
        
        
        
        
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        
        $spreadsheet = $reader->load($srcFile);
        $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
        
        $aFilterOption = array(
            'company_id' => $this->CurrentAccount()->company_id,
        );
        $aProvince      = $this->CommonFunction()->getListProvince();
        
        $iTotal                 = count($aDataSheet) - 3;
        $iTotalValidData        = 0;
        foreach ($aDataSheet as $index => $item) {
            if ( $index > 2 ) {
                $item['import_id'] = $id;
                $aDataDetail = $this->importDetailCreation($item, $aProvince);
                
                if ( isset($aDataDetail['valid_data']) ) {
                    $iTotalValidData = $iTotalValidData + (int)$aDataDetail['valid_data'];
                }
            }
        }
        
        $aDataUpdate = array(
            'total_record'          => $iTotal,
            'total_valid_data'      => $iTotalValidData,
        );
        $this->importFileTable->update($id, $aDataUpdate);
    }
}

