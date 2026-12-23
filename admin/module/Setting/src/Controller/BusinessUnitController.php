<?php
namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Application\Model\BusinessUnitTable;
use Setting\Form\BusinessUnitForm;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Application\Model\ProvinceTable;

class BusinessUnitController extends AbstractActionController
{
    private $businessUnitTable;
    private $provinceTable;
    
    public function __construct(BusinessUnitTable $businessUnitTable, ProvinceTable $provinceTable)
    {
        $this->businessUnitTable    = $businessUnitTable;
        $this->provinceTable        = $provinceTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => (int)$this->params()->fromQuery('province_id', 0),
            'keyword'                   => $this->params()->fromQuery('keyword'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'address'                   => $this->params()->fromQuery('address'),
            'status'                    => (int)$this->params()->fromQuery('status', -1),
            'from-created-date'         => $this->params()->fromQuery('from-created-date', ''),
            'to-created-date'           => $this->params()->fromQuery('to-created-date', ''),
            'from-closed-date'          => $this->params()->fromQuery('from-closed-date', ''),
            'to-closed-date'            => $this->params()->fromQuery('to-closed-date', ''),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );
        
        $optionProvince     = $this->CommonOption()->optionProvince();
        $optionStatus       = $this->optionLocalStatus();
        
        if ( $aFilter['act'] == 2 ) {
            $aResult = $this->businessUnitTable->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
                'optionStatus'          => $optionStatus,
            );
            
            $this->export($aResult, $aOption);
            exit();
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->businessUnitTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
        ]);
    }
    
    public function addAction()
    {
        $infoData = [
            'company_id'        => $this->CurrentAccount()->company_id
        ];
        $oForm = new BusinessUnitForm('create', $this->businessUnitTable, $infoData);
        
        $optionProvince = $this->optionLocalProvince();
        $oForm->get('province_id')->setValueOptions($optionProvince);
        
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                unset($aData['csrf']);
                
                $id = $this->businessUnitTable->add($aData);
                if ( (int)$id > 0 ) {
                    
                    $this->updateProvinceCode($aData);
                    
                    $aDataFile = array(
                        'object_id'     => $id,
                        'object_table'  => 'business_unit'
                    );
                    $this->CommonManageFile()->saveMulti($this->CurrentAccount(), $aDataFile);
                }
                
                return $this->redirect()->toRoute('setting/business-unit');
            }
            
        }
        
        $optionProvinceCode = $this->CommonOption()->optionProvinceCode();
        /*
        echo "<pre>";
        print_r($optionProvinceCode);
        echo "</pre>";
        */
        
        return new ViewModel([
            'oForm'                     => $oForm,
            'optionProvinceCode'        => $optionProvinceCode,
        ]);
    }
    
    public function editAction()
    {
        $sToken = $this->params()->fromQuery('token');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            return $this->redirect()->toRoute('setting/business-unit');
            exit();
        }
        
        
        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'data_id'           => $id,
        );
        $infoData = $this->businessUnitTable->getDataV3($aFilterData);
        
        $oForm = new BusinessUnitForm('update', $this->businessUnitTable, $infoData);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['modified_at']            = date('Y-m-d H:i:s');
                $aData['modified_by']            = $this->CurrentAccount()->id;
                
                
                unset($aData['csrf']);
                $this->businessUnitTable->update($id, $aData);
                
                $aData['province_id'] = $infoData->province_id;
                $this->updateProvinceCode($aData);
                
                return $this->redirect()->toRoute('setting/business-unit');
            }
        }
        
        $optionProvince = $this->CommonOption()->optionProvince();
        $oForm->setData($infoData);
        return new ViewModel([
            'oForm'                     => $oForm,
            'infoData'                  => $infoData,
            'optionProvince'            => $optionProvince,
        ]);
    }
    
    public function closeAction()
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
            
            $iDataId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            if ( $iDataId > 0 ) {
                $aFilter = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'data_id'           => $iDataId,
                );
                $infoData = $this->businessUnitTable->getDataV3($aFilter);
                
                if ( isset($infoData['is_closed']) && $infoData['is_closed'] == 0 ) {
                    $aDataUpdate = array(
                        'is_closed'        => 1,
                        'closed_at'        => date('Y-m-d H:i:s'),
                        'closed_by'        => $this->CurrentAccount()->id,
                        'note'             => trim($aPostData['note'])
                    );
                    $this->businessUnitTable->update($iDataId, $aDataUpdate);
                }
            }
            echo $iDataId;
            exit();
        }
    }
    
    protected function export($aData, $aOption)
    {
        $aFilter            = $aOption['filter'];
        $optionProvince     = $aOption['optionProvince'];
        $optionStatus       = $aOption['optionStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('DANH SÁCH PHÁP NHÂN');
        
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
        
        $iRowTableHeader = 1;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':R'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã ĐV');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Đơn vị');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Tên');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Tên viết tắt');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'MST');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Địa chỉ');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Trạng thái');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Ngày tạo');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Ngày đóng');
        
        $iOffset = 2;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['code']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['name']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['short_name']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['tax_code']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['address']);
            
            $sData = '';
            if (isset($optionStatus[$item['is_closed']])) {
                $sData = $optionStatus[$item['is_closed']];
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);
            $oActiveSheet->setCellValue('I'.$iOffset, $item['created_at']);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['closed_at']);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-phap-nhan.xlsx"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }
    
    protected function optionLocalProvince()
    {
        $aResult = [];
        
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
        );
        $aData = $this->businessUnitTable->getListProvince($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->id] = $item->name;
        }
        
        return $aResult;
    }
    
    protected function optionLocalStatus()
    {
        $aResult = [
            '0' => 'Active',
            '1' => 'Closed'
        ];
        
        return $aResult;
    }
    
    protected function updateProvinceCode($aData)
    {
        $infoAccount = $this->CurrentAccount();
        if ( $infoAccount->company_id == 2 ) {
            $infoProvince = $this->provinceTable->getData($aData['province_id']);
            if ( isset($infoProvince->id) && $infoProvince->code <> $aData['code'] ) {
                $aDataProvince = [
                    'code' => $aData['code']
                ];
                $this->provinceTable->update($infoProvince->id, $aDataProvince);
            }
        }
    }
}

