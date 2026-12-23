<?php
namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Application\Model\ImportFileTable;
use Card\Model\CardInfoTable;
use CardPartner\Model\CardPartnerTable;
use Card\Service\CardManager;
use Card\Form\ImportForm;
use Card\Model\ImportCardDetailTable;
use Card\Model\CardBatchTable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ImportController extends AbstractActionController
{
    private $aGlobalConfig;
    private $importFileTable;
    private $importDetailTable;
    private $cardInfoTable;
    private $cardPartnerTable;
    private $cardBatchTable;
    private $cardManager;
    private $type = 4;
    
    protected $sNote = '';
    
    public function __construct(
        $aGlobalConfig,
        ImportFileTable $importFileTable,
        ImportCardDetailTable $importDetailTable,
        CardInfoTable $cardInfoTable,
        CardPartnerTable $cardPartnerTable,
        CardBatchTable $cardBatchTable,
        CardManager $cardManager
    ) {
            $this->aGlobalConfig        = $aGlobalConfig;
            $this->importFileTable      = $importFileTable;
            $this->importDetailTable    = $importDetailTable;
            $this->cardInfoTable        = $cardInfoTable;
            $this->cardPartnerTable     = $cardPartnerTable;
            $this->cardBatchTable       = $cardBatchTable;
            $this->cardManager          = $cardManager;
    }
    
    
    
    public function uploadAction()
    {
        $infoImportFile     = array();
        $infoCardPartner    = array();
        $oForm              = new ImportForm();
        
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
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'created_by'        => $this->CurrentAccount()->id,
                        'card_partner_id'   => $aData['card_partner_id'],
                        'title'             => $aData['title'],
                        'confirmed'         => 0,
                        'type'              => $this->type
                    );
                    
                    if ( !empty($aData['attached_file']['tmp_name']) ) {
                        $srcFile = $aData['attached_file']['tmp_name'];
                        $aDataFile['file'] = $this->copyFile($srcFile);
                    }
                    
                    $id = $this->importFileTable->add($aDataFile);
                    if ( $id > 0 ) {
                        $this->readFile($id);
                        $infoImportFile = $this->importFileTable->getData($id);
                    }
                }
                else {
                    $iPartnerId = (int)$oForm->get('card_partner_id')->getValue();
                    $infoCardPartner = $this->cardPartnerTable->getData($iPartnerId);
                    if ( isset($infoCardPartner['id']) ) {
                        $optionCardPartner = array(
                            $infoCardPartner['id'] => $infoCardPartner['contract_code_postpaid'] .'. '. $infoCardPartner['name']
                        );
                        $oForm->get('card_partner_id')->setValueOptions($optionCardPartner);
                    }
                }
            }
            elseif ( $sAct == 'confirm' ) {
                $iImportId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
                if ( $iImportId > 0 ) {
                    $infoImportFile = $this->importFileTable->getData($iImportId);
                    if ( isset($infoImportFile['confirmed']) && $infoImportFile['confirmed'] == 0 ) {
                        $this->addCard($iImportId);
                        $this->importFileTable->update($iImportId, ['confirmed' => 1]);
                    }
                }
                echo $iImportId;
                exit();
            }
        }
        
        //$infoImportFile = $this->importFileTable->getData(36);
        
        
        $aDataDetail = array();
        if ( isset($infoImportFile['id']) ) {
            $infoCardPartner = $this->cardPartnerTable->getData($infoImportFile['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['contract_code_postpaid'] .'. '. $infoCardPartner['name']
                );
                $oForm->get('card_partner_id')->setValueOptions($optionCardPartner);
            }
            
            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'import_id'     => $infoImportFile['id']
            );
            $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        }
        
        return new ViewModel([
            'infoImportFile'        => $infoImportFile,
            'infoCardPartner'       => $infoCardPartner,
            'aDataDetail'           => $aDataDetail,
            'oForm'                 => $oForm,
        ]);
    }
    
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'title'                     => $this->params()->fromQuery('title'),
            'agency_id'                 => (int)$this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => -1,
            'confirmed'                 => 1,
            'type'                      => $this->type,
        );
        
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->importFileTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        $optionStatus = $this->optionLocalStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionAgency'              => $optionAgency,
            'optionStatus'              => $optionStatus,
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
                    'company_id'    => $this->CurrentAccount()->company_id,
                    'data_id'       => $id,
                );
                
                $infoData = $this->importFileTable->getDataV3($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 0) {
                    $iNewStatus = 2;
                    $aDataUpdate = array(
                        'active_status'     => $iNewStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'note'              => trim($aPostData['note'])
                    );
                    $this->importFileTable->update($id, $aDataUpdate);
                    
                    $infoCardBatch = $this->cardBatchTable->getDataByImportId($infoData['id']);
                    if ( isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 0 ) {
                        $iCardBatchId = $infoCardBatch['id'];
                        $aDataBatch = array(
                            'active_status'     => $iNewStatus,
                            'process_at'        => date('Y-m-d H:i:s'),
                            'process_by'        => $this->CurrentAccount()->id,
                            'notes'             => trim($aPostData['note'])
                        );
                        $this->cardBatchTable->update($iCardBatchId, $aDataBatch);
                        
                        $this->cardInfoTable->updateByBatch($iCardBatchId, ['active_status' => $iNewStatus]);
                    }
                }
            }
            echo $id;
            exit();
        }
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'title'                     => $this->params()->fromQuery('title'),
            'agency_id'                 => (int)$this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => 0,
            'confirmed'                 => 1,
            'type'                      => $this->type,
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->importFileTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'aPaginator'            => $aPaginator,
            'optionAgency'          => $optionAgency,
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
                    'company_id'    => $this->CurrentAccount()->company_id,
                    'data_id'       => $id,
                );
                
                $infoData = $this->importFileTable->getDataV3($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 2) {
                    $iNewStatus = 0;
                    if ($sAct == 'yes')         $iNewStatus = 3;
                    else                        $iNewStatus = 0;
                    
                    $aDataUpdate = array(
                        'active_status'     => $iNewStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'note'              => trim($aPostData['note'])
                    );
                    $this->importFileTable->update($id, $aDataUpdate);
                    
                    $infoCardBatch = $this->cardBatchTable->getDataByImportId($infoData['id']);
                    if ( isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 2 ) {
                        $iCardBatchId = $infoCardBatch['id'];
                        $aDataBatch = array(
                            'active_status'     => $iNewStatus,
                            'process_at'        => date('Y-m-d H:i:s'),
                            'process_by'        => $this->CurrentAccount()->id,
                            'notes'             => trim($aPostData['note'])
                        );
                        $this->cardBatchTable->update($iCardBatchId, $aDataBatch);
                        
                        $this->cardInfoTable->updateByBatch($iCardBatchId, ['active_status' => $iNewStatus]);
                    }
                    
                }
            }
            echo $id;
            exit();
        }
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'title'                     => $this->params()->fromQuery('title'),
            'agency_id'                 => (int)$this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => 2,
            'confirmed'                 => 1,
            'type'                      => $this->type,
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->importFileTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'aPaginator'            => $aPaginator,
            'optionAgency'          => $optionAgency,
        ]);
    }
    
    public function statusExpertiseAction()
    {
        $infoAccount = $this->CurrentAccount();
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
                    'company_id'    => $this->CurrentAccount()->company_id,
                    'data_id'       => $id,
                );
                
                $infoData = $this->importFileTable->getDataV3($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 3) {
                    $iNewStatus = 0;
                    if ($sAct == 'yes')         $iNewStatus = 1;
                    else                        $iNewStatus = 2;
                    
                    $aDataUpdate = array(
                        'active_status'     => $iNewStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'note'              => trim($aPostData['note'])
                    );
                    $this->importFileTable->update($id, $aDataUpdate);
                    
                    $infoCardBatch = $this->cardBatchTable->getDataByImportId($infoData['id']);
                    if ( isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 3 ) {
                        $iCardBatchId = $infoCardBatch['id'];
                        $aDataBatch = array(
                            'active_status'     => $iNewStatus,
                            'process_at'        => date('Y-m-d H:i:s'),
                            'process_by'        => $this->CurrentAccount()->id,
                            'notes'             => trim($aPostData['note'])
                        );
                        $this->cardBatchTable->update($iCardBatchId, $aDataBatch);
                        
                        $this->cardInfoTable->updateByBatch($iCardBatchId, ['active_status' => $iNewStatus]);
                    }
                    
                }
            }
            echo $id;
            exit();
        }
        
        $aFilter = array(
            'title'                     => $this->params()->fromQuery('title'),
            'agency_id'                 => (int)$this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => 3,
            'confirmed'                 => 1,
            'type'                      => $this->type,
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->importFileTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'aPaginator'            => $aPaginator,
            'optionAgency'          => $optionAgency,
        ]);
    }
    
    
    public function exportAction()
    {
        $iImportId      = (int)$this->params()->fromQuery('import_id');
        $iValidData     = (int)$this->params()->fromQuery('valid_data', -1);
        
        $aDataDetail = array();
        if ( $iImportId > 0 ) {
            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'import_id'     => $iImportId,
                'valid_data'    => $iValidData
            );
            $aDataDetail = $this->importDetailTable->fetchData($aFilter);
            
            
            $oSpreadsheet = new Spreadsheet();
            $oSpreadsheet->getProperties()->setCreator('ECard')
                ->setLastModifiedBy('ECard')
                ->setTitle('Dữ liệu import');
            
            $oSpreadsheet->setActiveSheetIndex(0);
            $oActiveSheet = $oSpreadsheet->getActiveSheet();
            
            $oActiveSheet->getColumnDimension('A')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('B')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('C')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('D')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('E')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('F')->setAutoSize(true);
            
            $iRowTableHeader = 1;
            $oActiveSheet->getStyle('A'. $iRowTableHeader .':F'. $iRowTableHeader)->applyFromArray([
                'font' => [
                    'bold'  => true,
                ]
            ]);
            $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
            $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'SỐ THẺ');
            $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'TÊN TRÊN THẺ');
            $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'ĐIÊN THOẠI');
            $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'HẠN MỨC THÁNG');
            $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'GHI CHÚ');
            
            
            $iOffset = 2;
            $stt = 0;
            foreach ($aDataDetail as $item) {
                $stt++;
                
                $oActiveSheet->setCellValue('A'.$iOffset, $stt);
                $oActiveSheet->getCell('B'.$iOffset)->setValueExplicit($item['card_number_import'], DataType::TYPE_STRING);
                $oActiveSheet->setCellValue('C'.$iOffset, $item['card_name']);
                $oActiveSheet->setCellValue('D'.$iOffset, $item['mobile']);
                $oActiveSheet->setCellValue('E'.$iOffset, $item['card_limit']);
                $oActiveSheet->setCellValue('F'.$iOffset, $item['note']);
                
                if ( $item['valid_data'] == 0 ) {
                    $oActiveSheet->getStyle('A'. $iOffset .':F'. $iOffset)->getFont()->setColor(new Color(Color::COLOR_RED));
                }
                
                $iOffset++;
            }
            
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="du-lieu-import.xlsx"');
            header('Cache-Control: max-age=0');
            header('Cache-Control: max-age=1');
            
            header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
            header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
            header('Pragma: public'); // HTTP/1.0
            
            $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
            $oWriter->save('php://output');
            
        }
        exit();
    }
    
    public function exportSuccDataAction()
    {
        $iImportId      = (int)$this->params()->fromQuery('import_id');
        if ( $iImportId > 0 ) {
            
            $infoAccount = $this->CurrentAccount();
            $infoCardBatch = $this->cardBatchTable->getDataByImportId($iImportId);
           
            $aFilter = array(
                'card_batch_id'     => $infoCardBatch['id'],
                'act'               => 2
            );
            $aDataDetail = $this->cardInfoTable->getListByBatch($infoAccount, $aFilter);
            
            $oSpreadsheet = new Spreadsheet();
            $oSpreadsheet->getProperties()->setCreator('ECard')
                ->setLastModifiedBy('ECard')
                ->setTitle('Dữ liệu import');
            
            $oSpreadsheet->setActiveSheetIndex(0);
            $oActiveSheet = $oSpreadsheet->getActiveSheet();
            
            $oActiveSheet->getColumnDimension('A')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('B')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('C')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('D')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('E')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('F')->setAutoSize(true);
            
            $iRowTableHeader = 1;
            $oActiveSheet->getStyle('A'. $iRowTableHeader .':E'. $iRowTableHeader)->applyFromArray([
                'font' => [
                    'bold'  => true,
                ]
            ]);
            $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
            $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'SỐ THẺ');
            $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'TÊN TRÊN THẺ');
            $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'ĐIÊN THOẠI');
            $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'HẠN MỨC THÁNG');
            
            
            $iOffset = 2;
            $stt = 0;
            foreach ($aDataDetail as $item) {
                $stt++;
                
                $oActiveSheet->setCellValue('A'.$iOffset, $stt);
                
                $sData = $this->cardManager->decryptV2($item['card_token']);
                $oActiveSheet->getCell('B'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
                $oActiveSheet->setCellValue('C'.$iOffset, $item['card_name']);
                $oActiveSheet->setCellValue('D'.$iOffset, $item['mobile']);
                $oActiveSheet->setCellValue('E'.$iOffset, $item['card_limit']);
                
                $iOffset++;
            }
            
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="du-lieu-thanh-cong.xlsx"');
            header('Cache-Control: max-age=0');
            header('Cache-Control: max-age=1');
            
            header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
            header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
            header('Pragma: public'); // HTTP/1.0
            
            $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
            $oWriter->save('php://output');
            
        }
        exit();
    }
    
    protected function readFile($id)
    {
        $infoImport = $this->importFileTable->getData($id);
        
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        
        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $infoImport['file'];
        $spreadsheet = $reader->load($srcFile);
        $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
        
        $infoPartner = $this->cardPartnerTable->getData($infoImport['card_partner_id']);
        
        $iTotal             = count($aDataSheet) - 1;
        $iTotalValidData    = 0;
        foreach ($aDataSheet as $index => $item) {
            if ( $index > 0 ) {
                $item['import_id'] = $id;
                $aCardData = $this->importDetail($item, $infoPartner);
            
                if ( isset($aCardData['valid_data']) ) {
                    $iTotalValidData = $iTotalValidData + (int)$aCardData['valid_data'];
                }
            }
        }
        
        $aDataUpdate = array(
            'total_record'          => $iTotal,
            'total_valid_data'      => $iTotalValidData,
        );
        $this->importFileTable->update($id, $aDataUpdate);
    }
    
    protected function importDetail($aData, $infoPartner)
    {
        $iValidData         = 1;
        $this->sNote        = '';
        
        $sCardNumber        = trim($aData[1]);
        
        $sCardName          = trim($aData[2]);
        $sCardName          = strip_tags($sCardName);
        $sCardName          = mb_strtoupper($sCardName, 'UTF-8');
        
        $sPhone             = trim($aData[3]);
        $iLimit             = (int)$aData[4];
        
        if ( empty($sCardNumber) ) {
            $iValidData = 0;
            $this->addNote('Số thẻ không được rỗng');
        }
        if ( empty($sCardName) ) {
            $iValidData = 0;
            $this->addNote('Tên trên thẻ không được rỗng');
        }
        if ( empty($sPhone) ) {
            $iValidData = 0;
            $this->addNote('Số điện thoại không được rỗng');
        }
        if ( $iLimit <= 0 ) {
            $iValidData = 0;
            $this->addNote('Hạn mức thẻ phải lớn 0');
        }
        
        
        if ( strlen($sCardNumber) != 16 ) {
            $iValidData = 0;
            $this->addNote('Số thẻ không hợp lệ');
        }
        else {
            $oValidator = new \Laminas\Validator\Digits();
            if ( !$oValidator->isValid($sCardNumber) ) {
                $iValidData = 0;
                $this->addNote('Số thẻ chứa các ký tự không hợp lệ');
            }
        }
        
        
        $sCardPrefix        = substr($sCardNumber, 0, 6);
        $sCardSuffix        = substr($sCardNumber, -6);
        $sCardIdentify      = substr($sCardNumber, 6, 2);
        $sCardToken         = $this->cardManager->encryptV2($sCardNumber);
        $sCardNumberDb      = $sCardPrefix .'***'. $sCardSuffix;
        
        //-- Check token
        $infoCard = $this->cardInfoTable->getDataByToken($sCardToken);
        if ( isset($infoCard['id']) ) {
            $iValidData = 0;
            $this->addNote('Mã thẻ đã tồn tại');
        }
        
        $aFilter = array(
            'import_id'     => $aData['import_id'],
            'card_token'    => $sCardToken,
        );
        $infoCardDetail = $this->importDetailTable->checkExist($aFilter);
        if ( isset($infoCardDetail['id']) ) {
            $iValidData = 0;
            $this->addNote('Mã thẻ đã tồn tại trong danh sách nhập liệu');
        }
        
        
        //-- Check phone
        if ( strlen($sPhone) != 10 ) {
            $iValidData = 0;
            $this->addNote('SĐT không hợp lệ');
        }
        else {
            $oValidator = new \Laminas\Validator\Digits();
            if ( $oValidator->isValid($sPhone) ) {
                $aFilter = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'card_partner_id'   => $infoPartner['id'],
                    'import_id'         => $aData['import_id'],
                    'mobile'            => $sPhone,
                );
                $infoCard = $this->cardInfoTable->checkExistPhone($aFilter);
                if ( isset($infoCard['id']) ) {
                    $iValidData = 0;
                    $this->addNote('SĐT đã tồn tại trên hệ thống');
                }
                
                $infoCardDetail = $this->importDetailTable->checkExistPhone($aFilter);
                if ( isset($infoCardDetail['id']) ) {
                    $iValidData = 0;
                    $this->addNote('SĐT đã tồn tại trong danh sách nhập liệu');
                }
            }
            else {
                $iValidData = 0;
                $this->addNote('SĐT chứa các ký tự không hợp lệ');
            }
        }
        
        
        if ( $iLimit > $infoPartner['partner_limit'] ) {
            $iValidData = 0;
            $this->addNote('Hạn mức thẻ lớn hơn hạn mức doanh nghiệp');
        }
        
        $aCardData = array(
            'import_id'             => $aData['import_id'],
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $infoPartner['province_id'],
            'agency_id'             => $infoPartner['agency_followup'],
            'card_partner_id'       => $infoPartner['id'],
            'customer_name'         => $infoPartner['name'],
            'customer_code'         => $infoPartner['customer_code'],
            'address'               => $infoPartner['address'],
            'contract_code'         => $infoPartner['contract_code_postpaid'],
            'card_name'             => $this->processDataInput($sCardName),
            'mobile'                => $this->processDataInput($sPhone),
            'card_limit'            => $iLimit,
            'card_limit_day'        => $iLimit,
            'card_prefix'           => $this->processDataInput($sCardPrefix),
            'card_suffix'           => $this->processDataInput($sCardSuffix),
            'card_identify'         => $this->processDataInput($sCardIdentify),
            'card_token'            => $this->processDataInput($sCardToken),
            'card_number'           => $this->processDataInput($sCardNumberDb),
            'card_number_import'    => $this->processDataInput($sCardNumber),
            'valid_data'            => $iValidData,
            'note'                  => $this->sNote,
        );
        
        $this->importDetailTable->add($aCardData);
        return $aCardData;
       
    }
    
    protected function addCard($iImportId)
    {
        $infoImport = $this->importFileTable->getData($iImportId);
        if ( !isset($infoImport['id']) ) {
            exit();
        }
        
        $infoCardPartner = $this->cardPartnerTable->getData($infoImport['card_partner_id']);
        if ( !isset($infoCardPartner['id']) ) {
            exit();
        }
        
        $sBatchName = $infoCardPartner['contract_code_postpaid'] . " - " . $infoImport['title'];
        $aBatchData = array(
            'agency_id'         => $infoCardPartner['agency_followup'],
            'company_id'        => $infoCardPartner['company_id'],
            'province_id'       => $infoCardPartner['province_id'],
            'name'              => $sBatchName,
            'code'              => $infoCardPartner['contract_code_postpaid'],
            'issue_number'      => $infoImport['total_valid_data'],
            'card_type'         => 0,
            'active_status'     => 0,
            'card_partner_id'   => $infoCardPartner['id'],
            'import_id'         => $infoImport['id'],
        );
        $iCardBatchId = $this->cardBatchTable->add($aBatchData);
        
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'import_id'     => $iImportId,
            'status'        => 0,
            'valid_data'    => 1,
        );
        $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        
        foreach ($aDataDetail as $item) {
            $aDataDetail = array(
                'company_id'        => $item['company_id'],
                'import_detail_id'  => $item['id'],
                'card_batch_id'     => $iCardBatchId,
            );
            $infoCard = $this->importDetailTable->addCardInfo($aDataDetail);
            
            if ( isset($infoCard['card_id']) ) {
                $sUrlQR = $this->cardManager->generateQRCode($infoCard, $this->aGlobalConfig['img_static']);
                if ( !empty($sUrlQR) ) {
                    $this->cardInfoTable->update($infoCard['card_id'], ['qr_url' => $sUrlQR]);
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
    
    protected function optionLocalStatus()
    {
        return array(
            '0' => 'Khởi tạo',
            '2' => 'Chờ kiểm duyệt',
            '3' => 'Chờ thẩm định',
            '1' => 'Đã thẩm định',
        );
    }
    
    protected function addNote($str)
    {
        if ( !empty( $this->sNote) ) {
            $this->sNote = $this->sNote . "<br>". $str;
        }
        else {
            $this->sNote = $str;
        }
    }
    
    protected function processDataInput($str)
    {
        $sResult = '';
        $str = trim($str);
        if ( !empty($str) ) {
            $sResult = strip_tags($str);
        }
        
        return $sResult;
    }
}

