<?php
namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use HeadOffice\Model\ImportCardTable;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOCardInfoTable;
use HeadOffice\Form\ImportCardForm;
use HeadOffice\Model\HOCardPartnerTable;
use Card\Service\CardManager;
use HeadOffice\Model\HOCardPartnerContractTable;

class ImportCardController extends AbstractActionController
{
    private $aGlobalConfig;
    private $importCardTable;
    private $hoCardInfoTable;
    private $hoCardPartnerTable;
    private $hoCPContractTable;
    private $cardManager;
    
    public function __construct($aGlobalConfig, 
        ImportCardTable $importCardTable, 
        HOCardInfoTable $hoCardInfoTable, 
        HOCardPartnerTable $hoCardPartnerTable,
        HOCardPartnerContractTable $hoCPContractTable,
        CardManager $cardManager
    ) {
            $this->aGlobalConfig        = $aGlobalConfig;
            $this->importCardTable      = $importCardTable;
            $this->hoCardInfoTable      = $hoCardInfoTable;
            $this->hoCardPartnerTable   = $hoCardPartnerTable;
            $this->hoCPContractTable    = $hoCPContractTable;
            $this->cardManager          = $cardManager;
    }
    
    public function indexAction()
    {
        $infoImportCard = array();
        $oForm = new ImportCardForm();
        
        if ( $this->getRequest()->isPost() ) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';
            
            if ( $sAct == 'upload' ) {
                $oForm->setData($aPostData);
                if ( $oForm->isValid() ) {
                    $aData = $oForm->getData();
                    
                    
                    $aDataFile = array(
                        'company_id'    => $this->CurrentAccount()->company_id,
                        'created_by'    => $this->CurrentAccount()->id
                    );
                    
                    if ( !empty($aData['attached_file']['tmp_name']) ) {
                        $srcFile = $aData['attached_file']['tmp_name'];
                        $aDataFile['file'] = $this->copyFile($srcFile);
                    }
                    
                    $id = $this->importCardTable->add($aDataFile);
                    if ( $id > 0 ) {
                        $this->readFile($id);
                        $infoImportCard = $this->importCardTable->getData($id);
                    }
                }
            }
            elseif ( $sAct == 'confirm' ) {
                $iImportId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
                if ( $iImportId > 0 ) {
                    $infoImportCard = $this->importCardTable->getData($iImportId);
                    if ( isset($infoImportCard['status']) && $infoImportCard['status'] == 0 ) {
                        $this->addCard($iImportId);
                        $this->importCardTable->update($iImportId, ['status' => 1]);
                    }
                }
                echo $iImportId;
                exit();
            }
        }
        
        return new ViewModel([
            'infoImportCard'        => $infoImportCard,
            'oForm'                 => $oForm,
        ]);
    }
    
    protected function readFile($id)
    {
        $infoData = $this->importCardTable->getData($id);
        
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        
        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $infoData['file'];
        $spreadsheet = $reader->load($srcFile);
        $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
      
        $iTotal             = count($aDataSheet);
        $iTotalValidData    = 0;
        foreach ($aDataSheet as $item) {
            $sCardNumber = trim($item[5]);
            $iLenCardNumber = strlen($sCardNumber);
            if ( $iLenCardNumber == 16 ) {
                $item['import_id'] = $id;
                $aCardData = $this->importDetail($item);
                if ( isset($aCardData['valid_data']) ) {
                    $iTotalValidData = $iTotalValidData + (int)$aCardData['valid_data'];
                }
            }
        }
        
        $aDataUpdate = array(
            'total_record'          => $iTotal,
            'total_valid_data'      => $iTotalValidData,
        );
        $this->importCardTable->update($id, $aDataUpdate);
    }
    
    protected function importDetail($aData)
    {
        $iValidData = 1;
        $sCardNumber = trim($aData[5]);
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'customer_code'     => $aData[1],
        );
        
        $aCardData = array(
            'import_id'             => $aData['import_id'],
            'company_id'            => $this->CurrentAccount()->company_id,
            'contract_code_ora'     => trim($aData[3]),
            'card_name'             => trim($aData[6]),
            'card_limit'            => (int)$aData[7],
            'card_limit_day'        => (int)$aData[7],
            'status'                => 0,
            'valid_data'            => $iValidData,
        );
        
        $aCardData['card_prefix']   = substr($sCardNumber, 0, 6);
        $aCardData['card_suffix']   = substr($sCardNumber, -6);
        $aCardData['card_token']    = $this->cardManager->encrypt($aCardData);
        $aCardData['card_number']   = $aCardData['card_prefix'] .'***'. $aCardData['card_suffix'];

        $infoCard = $this->hoCardInfoTable->getDataByToken($aCardData['card_token']);
        if ( !isset($infoCard['id']) ) {
            $infoPartner = $this->hoCardPartnerTable->getDataByCode($aFilter);
            if ( isset($infoPartner['id']) ) {
                $aCardData['card_partner_id']   = $infoPartner['id'];
                $aCardData['customer_code']     = $infoPartner['customer_code'];
                $aCardData['customer_name']     = $infoPartner['name'];
                $aCardData['address']           = $infoPartner['address'];
                
                $aFilterContract = array(
                    'card_partner_id'   => $infoPartner['id'],
                    'contract_code'     => $aData[2]
                );
                $infoContract = $this->hoCPContractTable->getDataV3($aFilterContract);
                
                if ( isset($infoContract['id']) ) {
                    $aCardData['contract_code']     = $infoContract['code'];
                    $aCardData['province_id']       = $infoContract['province_id'];
                    $aCardData['agency_id']         = $infoContract['agency_followup'];
                }
                else {
                    $aCardData['contract_code'] = '';
                    $aCardData['valid_data'] = 0;
                }
            }
            else {
                $aCardData['valid_data'] = 0;
            }
        }
        else {
            $aCardData['valid_data'] = 0;
        }
        
        $this->importCardTable->addDetail($aCardData);
        return $aCardData;
    }
    
    protected function addCard($iImportId)
    {
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'import_id'     => $iImportId
        );
        $aDataImport = $this->importCardTable->getListDetail($aFilter);
        
        foreach ($aDataImport as $item) {
            if ( isset($item['id']) ) {
                $aDataDetail = array(
                    'company_id' => $item['company_id'],
                    'import_detail_id' => $item['id'],
                );
                $infoCard = $this->importCardTable->addCardInfo($aDataDetail);
                
                if ( isset($infoCard['card_id']) ) {
                    $sUrlQR = $this->cardManager->generateQRCode($infoCard, $this->aGlobalConfig['img_static']);
                    if ( !empty($sUrlQR) ) {
                        $this->cardInfoTable->update($infoCard['card_id'], ['qr_url' => $sUrlQR]);
                    }
                }
            }
            
        }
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
}

