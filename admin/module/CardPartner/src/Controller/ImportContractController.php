<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Application\Model\ImportFileTable;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerContractTable;
use Application\Form\ImportFileForm;
use Laminas\View\Model\ViewModel;
use Laminas\Validator\Date;
use CardPartner\Model\ImportContractDetailTable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ImportContractController extends AbstractActionController
{
    private $importFileTable;
    private $cpTable;
    private $cpContractTable;
    private $importDetailTable;
    private $typeCreation   = 2;
    private $typeExpertise  = 3;
    
    protected $sNote = '';
    
    public function __construct(ImportFileTable $importFileTable, CardPartnerTable $cpTable, CardPartnerContractTable $cpContractTable, ImportContractDetailTable $importDetailTable)
    {
        $this->importFileTable      = $importFileTable;
        $this->cpTable              = $cpTable;
        $this->cpContractTable      = $cpContractTable;
        $this->importDetailTable    = $importDetailTable;
    }
    
    public function indexAction()
    {
        /*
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
        */
    }
    
    public function uploadCreationAction()
    {
        $infoImportFile = array();
        $oForm = new ImportFileForm();
        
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
                        'province_id'   => $this->CurrentAccount()->province_id,
                        'created_by'    => $this->CurrentAccount()->id,
                        'title'         => $aData['title'],
                        'confirmed'     => 0,
                        'type'          => $this->typeCreation
                    );
                    
                    if ( !empty($aData['attached_file']['tmp_name']) ) {
                        $srcFile = $aData['attached_file']['tmp_name'];
                        $aDataFile['file'] = $this->copyFile($srcFile);
                    }
                    
                    $id = $this->importFileTable->add($aDataFile);
                    if ( $id > 0 ) {
                        $this->readFileCreation($id);
                        $infoImportFile = $this->importFileTable->getData($id);
                    }
                }
            }
            elseif ( $sAct == 'confirm' ) {
                $iImportId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
                if ( $iImportId > 0 ) {
                    $infoImportFile = $this->importFileTable->getData($iImportId);
                    if ( isset($infoImportFile['confirmed']) && $infoImportFile['confirmed'] == 0 ) {
                        $this->addDataCreation($iImportId);
                        $this->importFileTable->update($iImportId, ['confirmed' => 1]);
                    }
                }
                echo $iImportId;
                exit();
            }
        }
        
        //$infoImportFile = $this->importFileTable->getData(23);
        
        $aDataDetail = array();
        if ( isset($infoImportFile['id']) ) {
            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'import_id'     => $infoImportFile['id']
            );
            $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        }
        
        
        return new ViewModel([
            'infoImportFile'        => $infoImportFile,
            'aDataDetail'           => $aDataDetail,
            'oForm'                 => $oForm,
        ]);
    }
    
    public function uploadExpertiseAction()
    {
        $infoImportFile = array();
        $oForm = new ImportFileForm();
        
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
                        'province_id'   => $this->CurrentAccount()->province_id,
                        'created_by'    => $this->CurrentAccount()->id,
                        'title'         => $aData['title'],
                        'confirmed'     => 0,
                        'type'          => $this->typeExpertise
                    );
                    
                    if ( !empty($aData['attached_file']['tmp_name']) ) {
                        $srcFile = $aData['attached_file']['tmp_name'];
                        $aDataFile['file'] = $this->copyFile($srcFile);
                    }
                    
                    $id = $this->importFileTable->add($aDataFile);
                    if ( $id > 0 ) {
                        $this->readFileExpertise($id);
                        $infoImportFile = $this->importFileTable->getData($id);
                    }
                }
            }
            elseif ( $sAct == 'confirm' ) {
                $iImportId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
                if ( $iImportId > 0 ) {
                    $infoImportFile = $this->importFileTable->getData($iImportId);
                    if ( isset($infoImportFile['confirmed']) && $infoImportFile['confirmed'] == 0 ) {
                        $this->updateExpertise($iImportId);
                        $this->importFileTable->update($iImportId, ['confirmed' => 1]);
                    }
                }
                echo $iImportId;
                exit();
            }
        }
        
        $aDataDetail = array();
        if ( isset($infoImportFile['id']) ) {
            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'import_id'     => $infoImportFile['id']
            );
            $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        }
        
        $iImportId = 95;
        $this->updateExpertise($iImportId);
        
        return new ViewModel([
            'infoImportFile'        => $infoImportFile,
            'aDataDetail'           => $aDataDetail,
            'oForm'                 => $oForm,
        ]);
    }
    
    public function statusCreationAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'title'                     => $this->params()->fromQuery('title'),
            'agency_id'                 => (int)$this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => -1,
            'confirmed'                 => 1,
            'type'                      => $this->typeCreation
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
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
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
            
            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct   = !empty($aPostData['act']) ? trim($aPostData['act']) : '';
            
            if ($id > 0) {
                $aFilter = array(
                    'company_id'    => $this->CurrentAccount()->company_id,
                    'data_id'       => $id,
                );
                
                $infoData = $this->importFileTable->getDataV3($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 2) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 3;
                    else                        $iStatus = 0;
                    
                    $aDataUpdate = array(
                        'active_status'     => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'note'              => trim($aPostData['note'])
                    );
                    $this->importFileTable->update($id, $aDataUpdate);
                    
                    $aDataCP = array(
                        'active_status'     => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['note'])
                    );
                    $iImportId      = $infoData['id'];
                    $iOldStatus     = 2;
                    $this->cpContractTable->updateStatusByImport($iImportId, $iOldStatus, $aDataCP);
                    
                }
            }
            echo $id;
            exit();
        }
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'active_status'             => 2,
            'confirmed'                 => 1,
            'type'                      => $this->type,
        );
        
        $aResult = $this->importFileTable->getList($infoAccount, $aFilter);
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'aResult'               => $aResult,
        ]);
    }
    
    public function statusExpertiseAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'title'                     => $this->params()->fromQuery('title'),
            'agency_id'                 => (int)$this->params()->fromQuery('agency_id', 0),
            'from-date'                 => $this->params()->fromQuery('from-date'),
            'to-date'                   => $this->params()->fromQuery('to-date'),
            'active_status'             => -1,
            'confirmed'                 => 1,
            'type'                      => $this->typeExpertise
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
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionAgency'              => $optionAgency,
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
            $oActiveSheet->getColumnDimension('G')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('H')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('I')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('J')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('K')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('L')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('M')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('N')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('O')->setAutoSize(true);
         
            
            $iRowTableHeader = 1;
            $oActiveSheet->getStyle('A'. $iRowTableHeader .':O'. $iRowTableHeader)->applyFromArray([
                'font' => [
                    'bold'  => true,
                ]
            ]);
            $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
            $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'MÃ ĐƠN VỊ');
            $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'TÊN ĐƠN VỊ');
            $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'MÃ KHÁCH HÀNG TRÊN ECARD');
            $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'MÃ HỢP ĐỒNG TRÊN ECARD');
            $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'TÊN KHÁCH HÀNG');
            $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Hạn mức tín dụng');
            $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Mức chiết khấu');
            $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Số tiền ký quỹ');
            $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Thời hạn thanh toán công nợ');
            $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'NGÀY BẮT ĐẦU HĐ');
            $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'NGÀY KẾT THÚC HĐ');
            $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'MÃ HĐ CMS');
            $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'MÃ HĐ TAXI CARD');
            $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'GHI CHÚ');
            
            $iRow = 2;
            $oActiveSheet->getStyle('A'. $iRow .':N'. $iRow)->getAlignment()->setHorizontal('center');
            $oActiveSheet->setCellValue('A'. $iRow, '1');
            $oActiveSheet->setCellValue('B'. $iRow, '2');
            $oActiveSheet->setCellValue('C'. $iRow, '3');
            $oActiveSheet->setCellValue('D'. $iRow, '4');
            $oActiveSheet->setCellValue('E'. $iRow, '5');
            $oActiveSheet->setCellValue('F'. $iRow, '6');
            $oActiveSheet->setCellValue('G'. $iRow, '7');
            $oActiveSheet->setCellValue('H'. $iRow, '8');
            $oActiveSheet->setCellValue('I'. $iRow, '9');
            $oActiveSheet->setCellValue('J'. $iRow, '10');
            $oActiveSheet->setCellValue('K'. $iRow, '11');
            $oActiveSheet->setCellValue('L'. $iRow, '12');
            $oActiveSheet->setCellValue('M'. $iRow, '13');
            $oActiveSheet->setCellValue('N'. $iRow, '14');
            
            $iRow = 3;
            $oActiveSheet->getStyle('A'. $iRow .':N'. $iRow)->getAlignment()->setHorizontal('center');
            $oActiveSheet->setCellValue('A'. $iRow, '-');
            $oActiveSheet->setCellValue('B'. $iRow, '*');
            $oActiveSheet->setCellValue('C'. $iRow, '*');
            $oActiveSheet->setCellValue('D'. $iRow, '*');
            $oActiveSheet->setCellValue('E'. $iRow, '-');
            $oActiveSheet->setCellValue('F'. $iRow, '*');
            $oActiveSheet->setCellValue('G'. $iRow, '*');
            $oActiveSheet->setCellValue('H'. $iRow, '*');
            $oActiveSheet->setCellValue('I'. $iRow, '-');
            $oActiveSheet->setCellValue('J'. $iRow, '*');
            $oActiveSheet->setCellValue('K'. $iRow, '*');
            $oActiveSheet->setCellValue('L'. $iRow, '*');
            $oActiveSheet->setCellValue('M'. $iRow, '*');
            $oActiveSheet->setCellValue('N'. $iRow, '-');
         
            
            $iOffset = 4;
            $stt = 0;
            foreach ($aDataDetail as $item) {
                $stt++;
                
                $oActiveSheet->setCellValue('A'.$iOffset, $stt);
                $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
                $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
                $oActiveSheet->setCellValue('D'.$iOffset, $item['customer_code']);
                $oActiveSheet->setCellValue('E'.$iOffset, $item['contract_code']);
                $oActiveSheet->setCellValue('F'.$iOffset, $item['customer_name']);
                
                $oActiveSheet->setCellValue('G'.$iOffset, $item['partner_limit']);
                $oActiveSheet->setCellValue('H'.$iOffset, $item['discount_name']);
                $oActiveSheet->setCellValue('I'.$iOffset, $item['balance']);
                $oActiveSheet->setCellValue('J'.$iOffset, $item['statement_payment_duedate']);
                $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($item['date_start'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($item['date_expire'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('M'.$iOffset)->setValueExplicit($item['contract_code_cms'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('N'.$iOffset)->setValueExplicit($item['contract_code_taxi_card'], DataType::TYPE_STRING);
                
                $oActiveSheet->setCellValue('O'.$iOffset, $item['note']);
                
                if ( $item['valid_data'] == 0 ) {
                    $oActiveSheet->getStyle('A'. $iOffset .':O'. $iOffset)->getFont()->setColor(new Color(Color::COLOR_RED));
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
        
        $aDataDetail = array();
        if ( $iImportId > 0 ) {
            $infoAccount = $this->CurrentAccount();
            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'import_id'     => $iImportId,
                'act'           => 2
            );
            $aDataDetail = $this->cpContractTable->getListByImport($infoAccount, $aFilter);
            
            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
            );
            $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
            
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
            $oActiveSheet->getColumnDimension('G')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('H')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('I')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('J')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('K')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('L')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('M')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('N')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('O')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('P')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('Q')->setAutoSize(true);
            $oActiveSheet->getColumnDimension('R')->setAutoSize(true);
            
            $iRowTableHeader = 1;
            $oActiveSheet->getStyle('A'. $iRowTableHeader .':O'. $iRowTableHeader)->applyFromArray([
                'font' => [
                    'bold'  => true,
                ]
            ]);
            $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
            $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'MÃ ĐƠN VỊ');
            $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'TÊN ĐƠN VỊ');
            $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'MÃ KHÁCH HÀNG TRÊN ECARD');
            $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'MÃ HỢP ĐỒNG TRÊN ECARD');
            $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'TÊN KHÁCH HÀNG');
            $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Hạn mức tín dụng');
            $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Mức chiết khấu');
            $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Số tiền ký quỹ');
            $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Thời hạn thanh toán công nợ');
            $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'NGÀY BẮT ĐẦU HĐ');
            $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'NGÀY KẾT THÚC HĐ');
            $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'MÃ HĐ CMS');
            $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'MÃ HĐ TAXI CARD');
            
            $iRow = 2;
            $oActiveSheet->getStyle('A'. $iRow .':N'. $iRow)->getAlignment()->setHorizontal('center');
            $oActiveSheet->setCellValue('A'. $iRow, '1');
            $oActiveSheet->setCellValue('B'. $iRow, '2');
            $oActiveSheet->setCellValue('C'. $iRow, '3');
            $oActiveSheet->setCellValue('D'. $iRow, '4');
            $oActiveSheet->setCellValue('E'. $iRow, '5');
            $oActiveSheet->setCellValue('F'. $iRow, '6');
            $oActiveSheet->setCellValue('G'. $iRow, '7');
            $oActiveSheet->setCellValue('H'. $iRow, '8');
            $oActiveSheet->setCellValue('I'. $iRow, '9');
            $oActiveSheet->setCellValue('J'. $iRow, '10');
            $oActiveSheet->setCellValue('K'. $iRow, '11');
            $oActiveSheet->setCellValue('L'. $iRow, '12');
            $oActiveSheet->setCellValue('M'. $iRow, '13');
            $oActiveSheet->setCellValue('N'. $iRow, '14');
            
            $iRow = 3;
            $oActiveSheet->getStyle('A'. $iRow .':N'. $iRow)->getAlignment()->setHorizontal('center');
            $oActiveSheet->setCellValue('A'. $iRow, '-');
            $oActiveSheet->setCellValue('B'. $iRow, '*');
            $oActiveSheet->setCellValue('C'. $iRow, '*');
            $oActiveSheet->setCellValue('D'. $iRow, '*');
            $oActiveSheet->setCellValue('E'. $iRow, '-');
            $oActiveSheet->setCellValue('F'. $iRow, '*');
            $oActiveSheet->setCellValue('G'. $iRow, '*');
            $oActiveSheet->setCellValue('H'. $iRow, '*');
            $oActiveSheet->setCellValue('I'. $iRow, '-');
            $oActiveSheet->setCellValue('J'. $iRow, '*');
            $oActiveSheet->setCellValue('K'. $iRow, '*');
            $oActiveSheet->setCellValue('L'. $iRow, '*');
            $oActiveSheet->setCellValue('M'. $iRow, '*');
            $oActiveSheet->setCellValue('N'. $iRow, '-');
            
            
            $iOffset = 4;
            $stt = 0;
            foreach ($aDataDetail as $item) {
                $stt++;
                
                $oActiveSheet->setCellValue('A'.$iOffset, $stt);
                $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
                $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
                $oActiveSheet->setCellValue('D'.$iOffset, $item['customer_code']);
                $oActiveSheet->setCellValue('E'.$iOffset, $item['code']);
                $oActiveSheet->setCellValue('F'.$iOffset, $item['customer_name']);
                $oActiveSheet->setCellValue('G'.$iOffset, $item['partner_limit']);
                
                $sData = '';
                if ( isset($optionDiscount[$item['discount_id']]) ) {
                    $sData = $optionDiscount[$item['discount_id']];
                }
                $oActiveSheet->setCellValue('H'.$iOffset, $sData);
                
                $oActiveSheet->setCellValue('I'.$iOffset, $item['balance']);
                $oActiveSheet->setCellValue('J'.$iOffset, $item['statement_payment_duedate']);
                
                $sData = '';
                if ( !empty($item['date_start']) ) {
                    $oDateTime = new \DateTime($item['date_start']);
                    $sData = $oDateTime->format('d-m-Y');
                }
                $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
                
                $sData = '';
                if ( !empty($item['date_expire']) ) {
                    $oDateTime = new \DateTime($item['date_expire']);
                    $sData = $oDateTime->format('d-m-Y');
                }
                $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
               
                $oActiveSheet->getCell('M'.$iOffset)->setValueExplicit($item['contract_code_cms'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('N'.$iOffset)->setValueExplicit($item['contract_code_taxi_card'], DataType::TYPE_STRING);
                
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
    
    protected function readFileCreation($id)
    {
        $infoData = $this->importFileTable->getData($id);
        
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        
        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $infoData['file'];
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
    
    protected function readFileExpertise($id)
    {
        $infoData = $this->importFileTable->getData($id);
        
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        
        $srcFile = $_SERVER['DOCUMENT_ROOT'] . $infoData['file'];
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
                $aDataDetail = $this->importDetailExpertise($item, $aProvince);
                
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
    
    protected function importDetailCreation($aData, $aProvince)
    {
        $iValidData         = 1;
        $this->sNote        = '';
        
        $sProvinceCode      = trim($aData[1]);
        $sProvinceName      = trim($aData[2]);
        $sCustomerCode      = trim($aData[3]);
        $sCustomerName      = trim($aData[5]);
        
        $sDiscountName      = trim($aData[7]);
        $iDiscountId        = $this->processDiscount($sDiscountName);
        
        $iLimit             = (int)$aData[6];
        $iBalance           = (int)$aData[8];
        $iPaymentDate       = (int)$aData[9];
        
        if ( empty($sProvinceCode) ) {
            $iValidData = 0;
            $this->addNote('Mã đơn vị không được rỗng');
        }
        if ( empty($sProvinceName) ) {
            $iValidData = 0;
            $this->addNote('Tên đơn vị không được rỗng');
        }
        if ( empty($sCustomerCode) ) {
            $iValidData = 0;
            $this->addNote('Mã KH không được rỗng');
        }
        if ( empty($sCustomerName) ) {
            $iValidData = 0;
            $this->addNote('Tên KH không được rỗng');
        }
        if ( $iLimit <= 0 ) {
            $iValidData = 0;
            $this->addNote('Hạn mức tính dụng phải lớn 0');
        }
        if ( $iLimit >= 10000000000 ) {
            $iValidData = 0;
            $this->addNote('Hạn mức tính dụng phải nhỏ hơn 10,000,000,000');
        }
        if ( empty($sDiscountName) ) {
            $iValidData = 0;
            $this->addNote('Mức chiết khấu không được rỗng');
        }
        if ( $iPaymentDate <= 0 ) {
            $iValidData = 0;
            $this->addNote('Thời hạn thanh toán công nợ phải lớn 0');
        }
        if ( empty($aData[10]) ) {
            $iValidData = 0;
            $this->addNote('Ngày bắt đầu hợp không được rỗng');
        }
        if ( empty($aData[11]) ) {
            $iValidData = 0;
            $this->addNote('Ngày kết thúc hợp không được rỗng');
        }
        if ( empty($aData[12]) ) {
            $iValidData = 0;
            $this->addNote('Mã hợp đồng trên CMS không được rỗng');
        }
        
        //-- process province
        $iProvinceId    = 0;
        $sCheckName     = '';
        if ( !empty($sProvinceCode) ) {
            foreach ($aProvince as $item) {
                if (  $item['code'] == $sProvinceCode ) {
                    $iProvinceId    = (int)$item['id'];
                    $sCheckName     = trim($item['name']);
                    break;
                }
            }
        }
        if ( $iProvinceId > 0 ) {
            if ( strtolower($sProvinceName) != strtolower($sCheckName) ) {
                $iValidData = 0;
                $this->addNote('Mã và tên đơn vị không khớp với hệ thống');
            }
        }
        else {
            $iValidData = 0;
            $this->addNote('Mã đơn vị không tồn tại');
        }
        
        
        
        //-- process card partner 
        $iCardPartnerId     = 0;
        $iPartnerType       = 0;
        $iAgencyFollowup    = 0;
        if ( !empty($sCustomerCode) ) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'customer_code'     => $sCustomerCode,
            );
            $infoCardPartner = $this->cpTable->getDataByCode($aFilter);
            if ( isset($infoCardPartner['id']) ) {
                $iCardPartnerId     = $infoCardPartner['id'];
                $sCheckName         = trim($infoCardPartner['name']);
                $iPartnerType       = $infoCardPartner['partner_type'];
                $iAgencyFollowup    = $infoCardPartner['agency_followup'];
                
                if ( strtolower($sCustomerName) != strtolower($sCheckName) ) {
                    $iValidData = 0;
                    $this->addNote('Mã và tên KH không khớp với hệ thống');
                }
                
                if ( $iProvinceId != $infoCardPartner['province_id'] ) {
                    $iValidData = 0;
                    $this->addNote('Mã ĐV và Mã ĐV của KH không khớp');
                }
                
                if ( $infoCardPartner['status'] == 1 ) {
                    $aFilter = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'card_partner_id'   => $iCardPartnerId,
                        'card_type'         => 0,
                    );
                    $infoContract = $this->cpContractTable->checkExist($aFilter);
                    if ( isset($infoContract['id']) ) {
                        $iValidData = 0;
                        $this->addNote('Hợp đồng đã tồn tại trên hệ thống');
                    }
                }
                else {
                    $iValidData = 0;
                    $this->addNote('Khách hàng ở chưa được thẩm định');
                }
            }
            else {
                $iValidData = 0;
                $this->addNote('Mã KH không tồn tại');
            }
        }
        
        
        if ( $iCardPartnerId > 0 ) {
            $aFilter = array(
                'import_id'             => $aData['import_id'],
                'card_partner_id'       => $iCardPartnerId,
            );
            $infoDetail = $this->importDetailTable->checkExistContract($aFilter);
            if ( isset($infoDetail['id']) ) {
                $iValidData = 0;
                $this->addNote('Hợp đồng đã tồn tại trong danh sách nhập liệu');
            }
        }
        
        if ( $iDiscountId <= 0 ) {
            $iValidData = 0;
            $this->addNote('Thông tin chiết khấu không hợp lệ');
        }
        
        $sStartDate = null;
        $sDate      = trim($aData[10]);
        $oValidator = new Date(['format' => 'd-m-Y', 'strict' => true]);
        $bolCheckDate = $oValidator->isValid($sDate);
        if ( $bolCheckDate ) {
            $oDateTime = new \DateTime($sDate);
            $sStartDate = $oDateTime->format('Y-m-d');
        }
        else {
            $iValidData = 0;
            $this->addNote('Ngày bắt đầu hợp đồng không hợp lệ');
        }
        
        $sEndDate       = null;
        $sDate          = trim($aData[11]);
        $oValidator = new Date(['format' => 'd-m-Y', 'strict' => true]);
        $bolCheckDate = $oValidator->isValid($sDate);
        if ( $bolCheckDate ) {
            $oDateTime = new \DateTime($sDate);
            $sEndDate = $oDateTime->format('Y-m-d');
        }
        else {
            $iValidData = 0;
            $this->addNote('Ngày kết thúc hợp đồng không hợp lệ');
        }
        
        if ( !empty($sStartDate) && !empty($sEndDate) ) {
            if ( $sStartDate > $sEndDate ) {
                $iValidData = 0;
                $this->addNote('Ngày bắt đầu không được lớn hơn ngày kết thúc');
            }
        }
        
        $aDataDetail = array(
            'import_id'                 => $aData['import_id'],
            'company_id'                => $this->CurrentAccount()->company_id,
            'province_id'               => $iProvinceId,
            'province_code'             => $this->processDataInput($sProvinceCode),
            'province_name'             => $this->processDataInput($sProvinceName),
            'card_partner_id'           => $iCardPartnerId,
            'partner_type'              => $iPartnerType,
            'agency_followup'           => $iAgencyFollowup,
            'customer_code'             => $this->processDataInput($sCustomerCode),
            'customer_name'             => $this->processDataInput($sCustomerName),
            'partner_limit'             => $iLimit,
            'balance'                   => $iBalance,
            'statement_payment_duedate' => $iPaymentDate,
            'discount_name'             => $this->processDataInput($sDiscountName),
            'discount_id'               => $iDiscountId,
            'date_start'                => $this->processDataInput($sStartDate),
            'date_expire'               => $this->processDataInput($sEndDate),
            'contract_code_cms'         => $this->processDataInput($aData[12]),
            'contract_code_taxi_card'   => $this->processDataInput($aData[13]),
            'valid_data'                => $iValidData, 
            'note'                      => $this->sNote
        );
        
        
        $this->importDetailTable->add($aDataDetail);
        return $aDataDetail;
    }
    
    protected function importDetailExpertise($aData, $aProvince)
    {
        $iValidData         = 1;
        $this->sNote        = '';
        
        $sProvinceCode      = trim($aData[1]);
        $sProvinceName      = trim($aData[2]);
        $sCustomerCode      = trim($aData[3]);
        $sContractCode      = trim($aData[4]);
        $sCustomerName      = trim($aData[5]);
        
        $sDiscountName      = trim($aData[7]);
        $iDiscountId        = $this->processDiscount($sDiscountName);
        
        $iLimit             = (int)$aData[6];
        $iBalance           = (int)$aData[8];
        $iPaymentDate       = (int)$aData[9];
        
        if ( empty($sProvinceCode) ) {
            $iValidData = 0;
            $this->addNote('Mã đơn vị không được rỗng');
        }
        if ( empty($sProvinceName) ) {
            $iValidData = 0;
            $this->addNote('Tên đơn vị không được rỗng');
        }
        if ( empty($sCustomerCode) ) {
            $iValidData = 0;
            $this->addNote('Mã KH không được rỗng');
        }
        if ( empty($sContractCode) ) {
            $iValidData = 0;
            $this->addNote('Mã hợp đồng không được rỗng');
        }
        if ( empty($sCustomerName) ) {
            $iValidData = 0;
            $this->addNote('Tên KH không được rỗng');
        }
        if ( $iLimit <= 0 ) {
            $iValidData = 0;
            $this->addNote('Hạn mức tính dụng phải lớn 0');
        }
        if ( empty($sDiscountName) ) {
            $iValidData = 0;
            $this->addNote('Mức chiết khấu không được rỗng');
        }
        if ( $iPaymentDate <= 0 ) {
            $iValidData = 0;
            $this->addNote('Thời hạn thanh toán công nợ phải lớn 0');
        }
        if ( empty($aData[10]) ) {
            $iValidData = 0;
            $this->addNote('Ngày bắt đầu hợp không được rỗng');
        }
        if ( empty($aData[11]) ) {
            $iValidData = 0;
            $this->addNote('Ngày kết thúc hợp không được rỗng');
        }
        if ( empty($aData[12]) ) {
            $iValidData = 0;
            $this->addNote('Mã hợp đồng trên CMS không được rỗng');
        }
        
        //-- process province
        $iProvinceId    = 0;
        $sCheckName     = '';
        if ( !empty($sProvinceCode) ) {
            foreach ($aProvince as $item) {
                if (  $item['code'] == $sProvinceCode ) {
                    $iProvinceId    = (int)$item['id'];
                    $sCheckName     = trim($item['name']);
                    break;
                }
            }
        }
        if ( $iProvinceId > 0 ) {
            if ( strtolower($sProvinceName) != strtolower($sCheckName) ) {
                $iValidData = 0;
                $this->addNote('Mã và tên đơn vị không khớp với hệ thống');
            }
        }
        else {
            $iValidData = 0;
            $this->addNote('Mã đơn vị không tồn tại');
        }
        
        
        
        //-- process card partner
        $iCardPartnerId = $iPartnerType = $iAgencyFollowup = 0;
        if ( !empty($sCustomerCode) ) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'customer_code'     => $sCustomerCode,
            );
            $infoCardPartner = $this->cpTable->getDataByCode($aFilter);
            if ( isset($infoCardPartner['id']) ) {
                $iCardPartnerId     = $infoCardPartner['id'];
                $sCheckName         = trim($infoCardPartner['name']);
                $iPartnerType       = $infoCardPartner['partner_type'];
                $iAgencyFollowup    = $infoCardPartner['agency_followup'];
                
                if ( strtolower($sCustomerName) != strtolower($sCheckName) ) {
                    $iValidData = 0;
                    $this->addNote('Mã và tên KH không khớp với hệ thống');
                }
                
                if ( $iProvinceId != $infoCardPartner['province_id'] ) {
                    $iValidData = 0;
                    $this->addNote('Mã ĐV và Mã ĐV của KH không khớp');
                }
            }
            else {
                $iValidData = 0;
                $this->addNote('Mã KH không tồn tại');
            }
        }
        
        if ( !empty($sContractCode) ) {
            $aFilter = array(
                'card_partner_id'   => $iCardPartnerId,
                'contract_code'     => $sContractCode
            );
            $infoContract = $this->cpContractTable->getDataV3($aFilter);
            if ( isset($infoContract['id']) ) {
                if ( $infoContract['active_status'] != 0 ) {
                    $iValidData = 0;
                    $this->addNote('Hợp đồng không ở trạng thái khởi tạo');
                }
            }
            else {
                $iValidData = 0;
                $this->addNote('Mã hợp đồng không tồn tại');
            }
        }
        
        if ( $iDiscountId <= 0 ) {
            $iValidData = 0;
            $this->addNote('Thông tin chiết khấu không hợp lệ');
        }
       
        $sStartDate = null;
        $sDate      = trim($aData[10]);
        $oValidator = new Date(['format' => 'd-m-Y', 'strict' => true]);
        $bolCheckDate = $oValidator->isValid($sDate);
        if ( $bolCheckDate ) {
            $oDateTime = new \DateTime($sDate);
            $sStartDate = $oDateTime->format('Y-m-d');
        }
        else {
            $iValidData = 0;
            $this->addNote('Ngày bắt đầu hợp đồng không hợp lệ');
        }
        
        $sEndDate       = null;
        $sDate          = trim($aData[11]);
        $oValidator = new Date(['format' => 'd-m-Y', 'strict' => true]);
        $bolCheckDate = $oValidator->isValid($sDate);
        if ( $bolCheckDate ) {
            $oDateTime = new \DateTime($sDate);
            $sEndDate = $oDateTime->format('Y-m-d');
        }
        else {
            $iValidData = 0;
            $this->addNote('Ngày kết thúc hợp đồng không hợp lệ');
        }
        
        if ( !empty($sStartDate) && !empty($sEndDate) ) {
            if ( $sStartDate > $sEndDate ) {
                $iValidData = 0;
                $this->addNote('Ngày bắt đầu không được lớn hơn ngày kết thúc');
            }
        }
        
        $aDataDetail = array(
            'import_id'                 => $aData['import_id'],
            'company_id'                => $this->CurrentAccount()->company_id,
            'province_id'               => $iProvinceId,
            'province_code'             => $this->processDataInput($sProvinceCode),
            'province_name'             => $this->processDataInput($sProvinceName),
            'card_partner_id'           => $iCardPartnerId,
            'partner_type'              => $iPartnerType,
            'agency_followup'           => $iAgencyFollowup,
            'customer_code'             => $this->processDataInput($sCustomerCode),
            'contract_code'             => $this->processDataInput($sContractCode),
            'customer_name'             => $this->processDataInput($sCustomerName),
            'partner_limit'             => $iLimit,
            'balance'                   => $iBalance,
            'statement_payment_duedate' => $iPaymentDate,
            'discount_name'             => $this->processDataInput($sDiscountName),
            'discount_id'               => $iDiscountId,
            'date_start'                => $this->processDataInput($sStartDate),
            'date_expire'               => $this->processDataInput($sEndDate),
            'contract_code_cms'         => $this->processDataInput($aData[12]),
            'contract_code_taxi_card'   => $this->processDataInput($aData[13]),
            'valid_data'                => $iValidData,
            'note'                      => $this->sNote
        );
        
        $this->importDetailTable->add($aDataDetail);
        return $aDataDetail;
    }
    
    protected function addDataCreation($iImportId)
    {
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'import_id'     => $iImportId,
            'valid_data'    => 1,
        );
        $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        
        
        foreach ($aDataDetail as $item) {
            if ( isset($item['id']) ) {
                $aDataContract = [
                    'company_id'                    => $this->CurrentAccount()->company_id,
                    'province_id'                   => $item['province_id'],
                    'card_partner_id'               => $item['card_partner_id'],
                    'partner_type'                  => $item['partner_type'],
                    'card_type'                     => 0,
                    'created_by'                    => $this->CurrentAccount()->id,
                    'balance'                       => $item['balance'],
                    'partner_limit'                 => $item['partner_limit'],
                    'statement_payment_duedate'     => $item['statement_payment_duedate'],
                    'discount_id'                   => $item['discount_id'],
                    'date_start'                    => $item['date_start'],
                    'date_expire'                   => $item['date_expire'],
                    'agency_followup'               => $item['agency_followup'],
                    'contract_code_cms'             => $item['contract_code_cms'],
                    'contract_code_taxi_card'       => $item['contract_code_taxi_card'],
                    'import_id'                     => $item['import_id'],
                ];
                
                
                $iContractId = $this->cpContractTable->add($aDataContract);
                if ( (int)$iContractId > 0 ) {
                    $sContractCode = 'HDTS' . str_pad($iContractId, 6, '0', STR_PAD_LEFT);
                    
                    $aUpdate = array(
                        'code'          => $sContractCode,
                    );
                    $this->cpContractTable->update($iContractId, $aUpdate);
                    
                    $aDataUpdate = array(
                        'contract_code_postpaid'            => $sContractCode,
                        'balance'                           => $aDataContract['balance'],
                        'partner_limit'                     => $aDataContract['partner_limit'],
                        'discount_id'                       => $aDataContract['discount_id'],
                        'province_id_postpaid_contract'     => $aDataContract['province_id'],
                    );
                    $this->cpTable->update($aDataContract['card_partner_id'], $aDataUpdate);
                }
                
            }
            
        }
    }
    
    
    protected function updateExpertise($iImportId)
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'import_id'     => $iImportId,
            'valid_data'    => 1
        );
        $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        
        foreach ($aDataDetail as $item) {
            if ( isset($item['card_partner_id']) && !empty($item['contract_code']) ) {
                
                $aFilter = array(
                    'card_partner_id'   => $item['card_partner_id'],
                    'contract_code'     => $item['contract_code']
                );
                $infoContract = $this->cpContractTable->getDataV3($aFilter);
                
                if ( isset($infoContract['id']) ) {
                    $aDataContract = array(
                        'active_status'     => 1,
                        'unblock_status'    => 1,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => 'Thẩm định qua file'
                    );
                    $this->cpContractTable->update($infoContract['id'], $aDataContract);
                    
                    if ( isset($infoContract['card_partner_id']) && $infoContract['card_partner_id'] > 0 ) {
                        $this->cpTable->update($infoContract['card_partner_id'], ['contract_postpaid_status' => 1]);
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
    
    protected function processDiscount($str)
    {
        $optionPartnerType = [
            '1' => 'chiet khau luy tien cho kh thong thuong',   
            '2' => 'chiet khau cho kh noi bo',
            '3' => 'chiet khau dac biet (loai 3)',
        ];
        
        $iPartnerType = -1;
        if ( !empty($str) ) {
            $str = $this->CommonFunction()->noSignLower($str);
            foreach ($optionPartnerType as $key => $val) {
                if ($str == $val) {
                    $iPartnerType = $key;
                    break;
                }
            }
        }
        
        return $iPartnerType;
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

