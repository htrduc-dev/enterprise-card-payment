<?php
namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class InvoiceExport
{
    public function detailStatement($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionExportType       = $aOption['optionExportType'];
        $optionExportStatus     = $aOption['optionExportStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BÁO CÁO TRẠNG THÁI XUẤT HÓA ĐƠN');
        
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
        
        $oActiveSheet->mergeCells('A2:L2');
        $oActiveSheet->getStyle('A2:L2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO TRẠNG THÁI XUẤT HÓA ĐƠN');
        
        
        $iRowTableHeader = 4;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':R'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã ĐV');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên ĐV QLKH');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Mã khách hàng');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Số hợp đồng');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Khách hàng');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Mã số thuế');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'NV quản lý');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Kỳ sao kê');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Tổng dư nợ trong kỳ');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Phân loại');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'Trạng thái');
        
        $iOffset = 5;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);   
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);   
            $oActiveSheet->setCellValue('D'.$iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['contract_code_postpaid']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['card_partner_name']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['tax_code']);
            $oActiveSheet->setCellValue('H'.$iOffset, $item['agency_fullname']);
            
            $sData = '';
            if (!empty($item[''])) {
                $oDateTime = new \DateTime($item['deb_statement_tdate']);
                $sData = 'Tháng ' . $oDateTime->format('m/Y');
            }
            $oActiveSheet->setCellValue('I'.$iOffset, $sData);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['amount_total']);
            
            $sData = '';
            if (isset($optionExportType[$item['created_invoice']])) {
                $sData = $optionExportType[$item['created_invoice']];
            }
            $oActiveSheet->setCellValue('K'.$iOffset, $sData);
            
            $sData = '';
            if (isset($optionExportStatus[$item['created_invoice']])) {
                $sData = $optionExportStatus[$item['created_invoice']];
            }
            $oActiveSheet->setCellValue('L'.$iOffset, $sData);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-KH-XHD.xlsx"');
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
}

