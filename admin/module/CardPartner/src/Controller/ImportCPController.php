<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Application\Model\ImportFileTable;
use CardPartner\Model\CardPartnerTable;
use Application\Form\ImportFileForm;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\ImportCPDetailTable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ImportCPController extends AbstractActionController
{
    private $cpTable;
    private $importFileTable;
    private $importDetailTable;
    private $type = 1;
    
    protected $sNote = '';
    
    public function __construct(CardPartnerTable $cpTable, ImportFileTable $importFileTable, ImportCPDetailTable $importDetailTable)
    {
        $this->cpTable              = $cpTable;
        $this->importFileTable      = $importFileTable;
        $this->importDetailTable    = $importDetailTable;
    }
    
    public function uploadAction()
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
                        'type'          => $this->type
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
            }
            elseif ( $sAct == 'confirm' ) {
                $iImportId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
                if ( $iImportId > 0 ) {
                    $infoImportFile = $this->importFileTable->getData($iImportId);
                    if ( isset($infoImportFile['confirmed']) && $infoImportFile['confirmed'] == 0 ) {
                        $this->addData($iImportId);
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
        
        
        return new ViewModel([
            'infoImportFile'        => $infoImportFile,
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
                    $aDataUpdate = array(
                        'active_status'     => 2,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'note'              => trim($aPostData['note'])
                    );
                    $this->importFileTable->update($id, $aDataUpdate);
                    
                    $aDataCP = array(
                        'status'            => 2,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['note'])
                    );
                    $iImportId      = $infoData['id'];
                    $iOldStatus     = 0;
                    $this->cpTable->updateStatusByImport($iImportId, $iOldStatus, $aDataCP);
                    
                    /*
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'partner_type'          => $infoData['partner_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => 2,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->addLogAction($aLogData);
                    */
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
                        'status'            => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['note'])
                    );
                    $iImportId      = $infoData['id'];
                    $iOldStatus     = 2;
                    $this->cpTable->updateStatusByImport($iImportId, $iOldStatus, $aDataCP);
                   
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
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;
                    
                    $aDataUpdate = array(
                        'active_status'     => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'note'              => trim($aPostData['note'])
                    );
                    $this->importFileTable->update($id, $aDataUpdate);
                    
                    $aDataCP = array(
                        'status'            => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['note'])
                    );
                    $iImportId      = $infoData['id'];
                    $iOldStatus     = 3;
                    $this->cpTable->updateStatusByImport($iImportId, $iOldStatus, $aDataCP);
                    
                    /*
                    if ($iStatus == 1) {
                        $aFilterCP = array(
                            'import_id'     => $iImportId,
                            'status'        => 1,
                            'act'           => 0,
                        );
                        $aCardPartner = $this->cpTable->getListByImport($infoAccount, $aFilterCP);
                        foreach ($aCardPartner as $item) {
                            $this->CommonFunction()->sendMailCardPartnerLogin($item->id);
                        }
                    }
                    */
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
            $oActiveSheet->getStyle('A'. $iRowTableHeader .':R'. $iRowTableHeader)->applyFromArray([
                'font' => [
                    'bold'  => true,
                ]
            ]);
            $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
            $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'MÃ ĐƠN VỊ');
            $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'TÊN ĐƠN VỊ');
            $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'MÃ SỐ THUẾ');
            $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'MÃ KH ECARD');
            $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'PHÂN LOẠI KH');
            $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'TÊN KHÁCH HÀNG');
            $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'LĨNH VỰC KINH DOANH');
            $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'ĐỊA CHỈ ĐKKD');
            $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'ĐỊA CHỈ XUẤT HÓA ĐƠN');
            $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'EMAIL DOANH NGHIỆP');
            $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'SALE QUẢN LÝ');
            $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'MÃ SALE TRÊN ECARD');
            $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'MÃ KHÁCH HÀNG CMS');
            $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'MÃ KHÁCH HÀNG Oracle');
            $oActiveSheet->setCellValue('P'. $iRowTableHeader, 'MÃ PO Oracle');
            $oActiveSheet->setCellValue('Q'. $iRowTableHeader, 'MÃ SALE QLKH Oracle');
            $oActiveSheet->setCellValue('R'. $iRowTableHeader, 'GHI CHÚ');
            
            
            $iRow = 2;
            $oActiveSheet->getStyle('A'. $iRow .':R'. $iRow)->getAlignment()->setHorizontal('center');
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
            $oActiveSheet->setCellValue('O'. $iRow, '15');
            $oActiveSheet->setCellValue('P'. $iRow, '16');
            $oActiveSheet->setCellValue('Q'. $iRow, '17');
            
            
            $iRow = 3;
            $oActiveSheet->getStyle('A'. $iRow .':R'. $iRow)->getAlignment()->setHorizontal('center');
            $oActiveSheet->setCellValue('A'. $iRow, '-');
            $oActiveSheet->setCellValue('B'. $iRow, '*');
            $oActiveSheet->setCellValue('C'. $iRow, '*');
            $oActiveSheet->setCellValue('D'. $iRow, '*');
            $oActiveSheet->setCellValue('E'. $iRow, '-');
            $oActiveSheet->setCellValue('F'. $iRow, '*');
            $oActiveSheet->setCellValue('G'. $iRow, '*');
            $oActiveSheet->setCellValue('H'. $iRow, '-');
            $oActiveSheet->setCellValue('I'. $iRow, '*');
            $oActiveSheet->setCellValue('J'. $iRow, '*');
            $oActiveSheet->setCellValue('K'. $iRow, '*');
            $oActiveSheet->setCellValue('L'. $iRow, '*');
            $oActiveSheet->setCellValue('M'. $iRow, '*');
            $oActiveSheet->setCellValue('N'. $iRow, '*');
            $oActiveSheet->setCellValue('O'. $iRow, '*');
            $oActiveSheet->setCellValue('P'. $iRow, '*');
            $oActiveSheet->setCellValue('Q'. $iRow, '*');
            
            
            $iOffset = 4;
            $stt = 0;
            foreach ($aDataDetail as $item) {
                $stt++;
                
                $oActiveSheet->setCellValue('A'.$iOffset, $stt);
                $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
                $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
                $oActiveSheet->setCellValue('D'.$iOffset, $item['tax_code']);
                $oActiveSheet->setCellValue('E'.$iOffset, '');
                $oActiveSheet->setCellValue('F'.$iOffset, $item['partner_type_name']);
                $oActiveSheet->setCellValue('G'.$iOffset, $item['customer_name']);
                $oActiveSheet->setCellValue('H'.$iOffset, $item['business_areas']);
                $oActiveSheet->setCellValue('I'.$iOffset, $item['address']);
                $oActiveSheet->setCellValue('J'.$iOffset, $item['invoice_address']);
                $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($item['email'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($item['agency_name'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('M'.$iOffset)->setValueExplicit($item['agency_id'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('N'.$iOffset)->setValueExplicit($item['cms_customer_code'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('O'.$iOffset)->setValueExplicit($item['orc_code'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('P'.$iOffset)->setValueExplicit($item['orc_po_code'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('Q'.$iOffset)->setValueExplicit($item['orc_sale_code'], DataType::TYPE_STRING);
                
                $oActiveSheet->setCellValue('R'.$iOffset, $item['note']);
                
                if ( $item['valid_data'] == 0 ) {
                    $oActiveSheet->getStyle('A'. $iOffset .':R'. $iOffset)->getFont()->setColor(new Color(Color::COLOR_RED));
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
            $aDataDetail = $this->cpTable->getListByImport($infoAccount, $aFilter);
            
            $optionPartnerType = $this->CardPartnerOption()->optionPartnerType();
            $optionBusinessAreas = $this->CommonOption()->optionBusinessAreas();
            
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
            $oActiveSheet->getStyle('A'. $iRowTableHeader .':R'. $iRowTableHeader)->applyFromArray([
                'font' => [
                    'bold'  => true,
                ]
            ]);
            $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
            $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'MÃ ĐƠN VỊ');
            $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'TÊN ĐƠN VỊ');
            $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'MÃ SỐ THUẾ');
            $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'MÃ KH ECARD');
            $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'PHÂN LOẠI KH');
            $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'TÊN KHÁCH HÀNG');
            $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'LĨNH VỰC KINH DOANH');
            $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'ĐỊA CHỈ ĐKKD');
            $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'ĐỊA CHỈ XUẤT HÓA ĐƠN');
            $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'EMAIL DOANH NGHIỆP');
            $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'SALE QUẢN LÝ');
            $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'MÃ SALE TRÊN ECARD');
            $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'MÃ KHÁCH HÀNG CMS');
            $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'MÃ KHÁCH HÀNG Oracle');
            $oActiveSheet->setCellValue('P'. $iRowTableHeader, 'MÃ PO Oracle');
            $oActiveSheet->setCellValue('Q'. $iRowTableHeader, 'MÃ SALE QLKH Oracle');
            
            
            $iOffset = 2;
            $stt = 0;
            foreach ($aDataDetail as $item) {
                $stt++;
                
                $oActiveSheet->setCellValue('A'.$iOffset, $stt);
                $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
                $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
                $oActiveSheet->setCellValue('D'.$iOffset, $item['tax_code']);
                $oActiveSheet->setCellValue('E'.$iOffset, $item['customer_code']);
                
                $sData = '';
                if ( isset($optionPartnerType[$item['partner_type']]) ) {
                    $sData = $optionPartnerType[$item['partner_type']];
                }
                $oActiveSheet->setCellValue('F'.$iOffset, $sData);
                
                $oActiveSheet->setCellValue('G'.$iOffset, $item['name']);
                
                $sData = '';
                if ( isset($optionBusinessAreas[$item['business_areas_id']]) ) {
                    $sData = $optionBusinessAreas[$item['business_areas_id']];
                }
                $oActiveSheet->setCellValue('H'.$iOffset, $sData);
                
                $oActiveSheet->setCellValue('I'.$iOffset, $item['address']);
                $oActiveSheet->setCellValue('J'.$iOffset, $item['invoice_address']);
                $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($item['email'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($item['agency_name'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('M'.$iOffset)->setValueExplicit($item['agency_followup'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('N'.$iOffset)->setValueExplicit($item['cms_customer_code'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('O'.$iOffset)->setValueExplicit($item['orc_code'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('P'.$iOffset)->setValueExplicit($item['orc_po_code'], DataType::TYPE_STRING);
                $oActiveSheet->getCell('Q'.$iOffset)->setValueExplicit($item['orc_sale_code'], DataType::TYPE_STRING);
                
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
        $aAgency        = $this->CommonFunction()->getListAgency($aFilterOption);
        
        $iTotal                 = count($aDataSheet) - 3;
        $iTotalValidData        = 0;
        foreach ($aDataSheet as $index => $item) {
            if ( $index > 2 ) {
                $item['import_id'] = $id;
                $aDataDetail = $this->importDetail($item, $aProvince, $aAgency);
                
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
    
    protected function importDetail($aData, $aProvince, $aAgency)
    {
        $iValidData         = 1;
        $this->sNote        = '';
        
        $sProvinceCode      = trim($aData[1]);
        $sProvinceName      = trim($aData[2]);
        $sTaxCode           = trim($aData[3]);
        
        $sPartnerTypeName   = trim($aData[5]);
        $iPartnerType       = $this->processPartnerType($sPartnerTypeName);
        
        $sCustomerName      = trim($aData[6]);
        $sCustomerName      = strip_tags($sCustomerName);
        $sCustomerName      = mb_strtoupper($sCustomerName, 'UTF-8');
        $sBusinessAreas     = trim($aData[7]);
        $iBusinessAreasId   = $this->processBusinessAreas($sBusinessAreas);
        
        $sAddress           = trim($aData[8]);
        $sInvoiceAddress    = trim($aData[9]);
        $sEmail             = trim($aData[10]);
        
        $sAgencyName        = trim($aData[11]);
        $iAgencyId          = (int)$aData[12];
        $sCmsCustomerCode   = trim($aData[13]);
        $sOrcCode           = trim($aData[14]);
        $sOrcPOCode         = trim($aData[15]);
        $sOrcSaleCode       = trim($aData[16]);
        $sOrcBusinessUnit   = $sProvinceCode;
        
        if ( empty($sProvinceCode) ) {
            $iValidData = 0;
            $this->addNote('Mã đơn vị không được rỗng');
        }
        if ( empty($sProvinceName) ) {
            $iValidData = 0;
            $this->addNote('Tên đơn vị không được rỗng');
        }
        if ( empty($sTaxCode) ) {
            $iValidData = 0;
            $this->addNote('Mã số thuế không được rỗng');
        }
        if ( empty($sPartnerTypeName) ) {
            $iValidData = 0;
            $this->addNote('Phân loại KH không được rỗng');
        }
        if ( empty($sCustomerName) ) {
            $iValidData = 0;
            $this->addNote('Tên khách hàng không được rỗng');
        }
        if ( empty($sAddress) ) {
            $iValidData = 0;
            $this->addNote('Đia chỉ ĐKKD không được rỗng');
        }
        if ( empty($sInvoiceAddress) ) {
            $iValidData = 0;
            $this->addNote('Đia chỉ xuất hóa đơn không được rỗng');
        }
        if ( empty($sEmail) ) {
            $iValidData = 0;
            $this->addNote('Email doanh nghiệp không được rỗng');
        }
        if ( empty($sAgencyName) ) {
            $iValidData = 0;
            $this->addNote('Sale quản lý không được rỗng');
        }
        if ( empty($iAgencyId) ) {
            $iValidData = 0;
            $this->addNote('Mã Sale quản lý ECard không được rỗng');
        }
        if ( empty($sCmsCustomerCode) ) {
            $iValidData = 0;
            $this->addNote('Mã KH trên CMS không được rỗng');
        }
        if ( empty($sOrcCode) ) {
            $iValidData = 0;
            $this->addNote('Mã KH trên Oracle không được rỗng');
        }
        if ( empty($sOrcPOCode) ) {
            $iValidData = 0;
            $this->addNote('Mã PO trên Oracle không được rỗng');
        }
        if ( empty($sOrcSaleCode) ) {
            $iValidData = 0;
            $this->addNote('Mã NV Sale trên Oracle không được rỗng');
        }
        
        //-- process province
        $iProvinceId    = 0;
        $sCheckName     = '';
        if ( !empty($sProvinceCode) ) {
            foreach ($aProvince as $item) {
                if (  $item['code'] == $sProvinceCode ) {
                    $iProvinceId        = (int)$item['id'];
                    $sCheckName         = trim($item['name']);
                    $sOrcBusinessUnit   = trim($item['business_unit_name']);
                    break;
                }
            }
        }
        if ( $iProvinceId > 0 ) {
            //$sProvinceName  = $this->CommonFunction()->noSignLower($sProvinceName);
            //$sCheckName     = $this->CommonFunction()->noSignLower($sCheckName);
            if ( strtolower($sProvinceName) != strtolower($sCheckName) ) {
                $iValidData = 0;
                $this->addNote('Mã và tên đơn vị không khớp với hệ thống');
            }
        }
        else {
            $iValidData = 0;
            $this->addNote('Mã đơn vị không tồn tại');
        }
        
        //-- process Tax Code
        if ( strlen($sTaxCode) == 10 || strlen($sTaxCode) == 14 ) {
            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'import_id'     => $aData['import_id'],
                'tax_code'      => $sTaxCode,
            );
            
            if ( strlen($sTaxCode) == 10 ) {
                $oValidatorTaxCode = new \Laminas\Validator\Digits();
                if ( !$oValidatorTaxCode->isValid($sTaxCode) ) {
                    $iValidData = 0;
                    $this->addNote('MST chứa các ký tự không hợp lệ');
                }
            }
            if ( strlen($sTaxCode) == 14 ) {
                $oValidatorTaxCode = new \Laminas\Validator\Regex(['pattern' => '/([0-9]{10})(-{1})([0-9]{3})/']);
                if ( !$oValidatorTaxCode->isValid($sTaxCode) ) {
                    $iValidData = 0;
                    $this->addNote('MST chứa các ký tự không hợp lệ');
                }
            }
            
            
            $infoCheckData = $this->cpTable->checkExistTaxCode($aFilter);
            if ( isset($infoCheckData['id']) ) {
                $iValidData = 0;
                $this->addNote('MST đã tồn tại trong hệ thống');
            }
            
            $infoCheckData = $this->importDetailTable->checkExistTaxCode($aFilter);
            if ( isset($infoCheckData['id']) ) {
                $iValidData = 0;
                $this->addNote('MST đã tồn tại trên file');
            }
        }
        else {
            $iValidData = 0;
            $this->addNote('Mã số thuế không hợp lệ');
        }
        
       
        
        // Partner type
        if ( $iPartnerType > -1 ) {
            if ( strlen($sTaxCode) == 10 ) {
                if ( !in_array($iPartnerType, [0, 1]) ) {
                    $iValidData = 0;
                    $this->addNote('Loại khách hàng không hợp lệ');
                }
            }
            if ( strlen($sTaxCode) == 14 ) {
                if ( !in_array($iPartnerType, [2, 3]) ) {
                    $iValidData = 0;
                    $this->addNote('Loại khách hàng không hợp lệ');
                }
            }
        }
        else {
            $iValidData = 0;
            $this->addNote('Không tìm thấy loại khách hàng');
        }
        
        //-- process agency
        $bolAgency          = false;
        $sCheckName         = '';
        $iCheckProvince     = '';
        $iCheckRoleAgency   = 0;
        if ( $iAgencyId > 0 ) {
            foreach ($aAgency as $item) {
                if (  $item['id'] == $iAgencyId ) {
                    $bolAgency          = true;
                    $sCheckName         = trim($item['fullname']);
                    $iCheckProvince     = (int)$item['province_id'];
                    $iCheckRoleAgency   = (int)$item['role_id'];
                    break;
                }
            }
        }
        if ( $bolAgency ) {
            if ( strtolower($sAgencyName) != strtolower($sCheckName) ) {
                $iValidData = 0;
                $this->addNote('Mã và tên nhân viên không khớp với hệ thống');
            }
            if ( $iCheckProvince != $iProvinceId ) {
                $iValidData = 0;
                $this->addNote('ĐV quản lý KH khác ĐV quản lý nhân viên');
            }
            if ( !in_array($iCheckRoleAgency, [5, 8]) ) {
                $iValidData = 0;
                $this->addNote('Nhân viên không thuộc nhóm Sale hay quản lý Sale');
            }
        }
        else {
            $iValidData = 0;
            $this->addNote('Mã nhân viên không tồn tại trên hệ thống ECARD');
        }
        
        $aDataDetail = array(
            'import_id'                 => $aData['import_id'],
            'company_id'                => $this->CurrentAccount()->company_id,
            'province_id'               => $iProvinceId,
            'province_code'             => $this->processDataInput($sProvinceCode),
            'province_name'             => $this->processDataInput($sProvinceName),
            'tax_code'                  => $this->processDataInput($sTaxCode),
            'partner_type_name'         => $this->processDataInput($sPartnerTypeName),
            'partner_type'              => $iPartnerType,
            'customer_name'             => $this->processDataInput($sCustomerName),
            'business_areas'            => $this->processDataInput($sBusinessAreas),
            'business_areas_id'         => $iBusinessAreasId,
            'address'                   => $this->processDataInput($aData[8]),
            'invoice_address'           => $this->processDataInput($aData[9]),
            'email'                     => $this->processDataInput($aData[10]),
            'tel'                       => '',
            'agency_name'               => $this->processDataInput($aData[11]),
            'agency_id'                 => (int)$aData[12],
            'cms_customer_code'         => $this->processDataInput($aData[13]),
            'orc_code'                  => $this->processDataInput($aData[14]),
            'orc_po_code'               => $this->processDataInput($aData[15]),
            'orc_sale_code'             => $this->processDataInput($aData[16]),
            'orc_business_unit'         => $this->processDataInput($sOrcBusinessUnit),
            'valid_data'                => $iValidData,
            'note'                      => $this->sNote
        );
        
        $this->importDetailTable->add($aDataDetail);
        return $aDataDetail;
        
    }
    
    protected function addData($iImportId)
    {
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'import_id'     => $iImportId,
            'valid_data'    => 1,
        );
        $aDataDetail = $this->importDetailTable->fetchData($aFilter);
        
        
        foreach ($aDataDetail as $item) {
            if ( isset($item['id']) ) {
                $aDataCP = [
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $item['province_id'],
                    'agency_id'             => $this->CurrentAccount()->id,
                    'create_date'           => date("Y-m-d H:i:s"),
                    'modidate'              => date("Y-m-d H:i:s"),
                    'name'                  => $item['customer_name'],
                    'tax_code'              => $item['tax_code'],
                    'address'               => $item['address'],
                    'invoice_address'       => $item['invoice_address'],
                    'email'                 => $item['email'],
                    'partner_type'          => $item['partner_type'],
                    'business_areas_id'     => $item['business_areas_id'],
                    'agency_followup'       => $item['agency_id'],
                    
                    'cms_customer_code'     => $item['cms_customer_code'],
                    'orc_code'              => $item['orc_code'],
                    'orc_po_code'           => $item['orc_po_code'],
                    'orc_sale_code'         => $item['orc_sale_code'],
                    'orc_business_unit'     => $item['orc_business_unit'],
                    'import_id'             => $item['import_id'],
                ];
                
                $aDataCP['card_partner_id'] = $this->cpTable->add($aDataCP);
                if ( (int)$aDataCP['card_partner_id'] > 0 ) {
                    $sCode = $this->cpTable->generateCode($aDataCP);
                    
                    $aUpdate = array(
                        'partner_username'          => $sCode,
                        'customer_code'             => $sCode,
                    );
                    $this->cpTable->update($aDataCP['card_partner_id'], $aUpdate);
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
    
    protected function processProvince($sCode, $sName, $aProvince)
    {
        $iProvinceId    = 0;
        $sProvinceName  = '';
        if ( !empty($sProvinceCode) ) {
            foreach ($aProvince as $item) {
                if (  $item['code'] == $sCode ) {
                    $iProvinceId    = (int)$item['id'];
                    $sProvinceName  = $item['name'];
                    break;
                }
            }
        }
        
        $sProvinceName = $this->CommonFunction()->noSignLower($sProvinceName);
        $sName = $this->CommonFunction()->noSignLower($sName);
        if ($sProvinceName != $sName) {
            
        }
    }
    
    protected function processPartnerType($str)
    {
        $optionPartnerType = [
            '0' => 'doanh nghiep',
            '1' => 'ca nhan',
            '2' => 'van phong dai dien',
            '3' => 'cn - cty thanh vien',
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
    
    protected function processBusinessAreas($str)
    {
        $optionBusinessAreas = [
            '1' => 'bat dong san',
            '2' => 'dich vu',
            '3' => 'nong nghiep',
            '4' => 'tai chinh',
            '5' => 'ban le',
            '6' => 'san xuat',
            '7' => 'thong tin',
        ];
            
        
        $iBusinessAreasId = 99;
        if ( !empty($str) ) {
            $str = $this->CommonFunction()->noSignLower($str);
            foreach ($optionBusinessAreas as $key => $val) {
                if ($str == $val) {
                    $iBusinessAreasId = $key;
                    break;
                }
            }
        }
        
        return $iBusinessAreasId;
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

