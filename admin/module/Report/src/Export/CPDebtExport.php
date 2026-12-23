<?php
namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class CPDebtExport
{
    public function export($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionStatus           = $aOption['optionStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
        ->setLastModifiedBy('ECard')
        ->setTitle('Báo cáo tổng dư nợ');
        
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
        
        
        
        $oActiveSheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã ĐV');
        $oActiveSheet->setCellValue('C1', 'Tên ĐVQLKH');
        $oActiveSheet->setCellValue('D1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('E1', 'Số hợp đồng');
        $oActiveSheet->setCellValue('F1', 'Khách hàng');
        $oActiveSheet->setCellValue('G1', 'Tổng hạn mức được cấp');
        $oActiveSheet->setCellValue('H1', 'Tổng dư nợ chưa thanh toán');
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['contract_code_postpaid']);
            $oActiveSheet->setCellValue('F' . $iOffset, $item['name']);
            $oActiveSheet->setCellValue('G' . $iOffset, $item['partner_limit']);
            $oActiveSheet->setCellValue('H' . $iOffset, $item['partner_debt']);
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bao-cao-tong-du-no.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }
    
    
    public function statementPeriod($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Báo cáo chi tiết dư nợ phát sinh');
        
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
        
        
        $oActiveSheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã ĐV');
        $oActiveSheet->setCellValue('C1', 'Tên ĐVQLKH');
        $oActiveSheet->setCellValue('D1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('E1', 'Số hợp đồng');
        $oActiveSheet->setCellValue('F1', 'Khách hàng');
        $oActiveSheet->setCellValue('G1', 'Kỳ sao kê');
        $oActiveSheet->setCellValue('H1', 'Dư nợ phát sinh trong ky');
        $oActiveSheet->setCellValue('I1', 'Đã thanh toán');
        $oActiveSheet->setCellValue('J1', 'Dư nợ còn lại');
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['contract_code_postpaid']);
            $oActiveSheet->setCellValue('F' . $iOffset, $item['card_partner_name']);
            
            $sData = '';
            if ( !empty($item['statement_date']) ) {
                $oDateTime = new \DateTime($item['statement_date']);
                $sData = 'Tháng '. $oDateTime->format('m/Y');
            }
            $oActiveSheet->setCellValue('G' . $iOffset, $sData);
            
            if ( (int)$item['adjust_payment_amount'] > 0 ) {
                $iTotalPayment = (int)$item['adjust_payment_amount'];
            }
            else {
                $iTotalPayment = (int)$item['amount_after_discount'];
            }
            $oActiveSheet->getStyle('H'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('H' . $iOffset, $iTotalPayment);
            
            $oActiveSheet->getStyle('I'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('I' . $iOffset, $item['amount_paid']);
            
            $iData = $iTotalPayment - $item['amount_paid'];
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J' . $iOffset, $iData);
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bc-chi-tiet-du-no-phat-sinh.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }
    
    public function detail($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Bảng kê thanh toán dư nợ');
        
        $oSpreadsheet->setActiveSheetIndex(0);
        $oActiveSheet = $oSpreadsheet->getActiveSheet();
        
        $oActiveSheet->getColumnDimension('A')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('B')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('C')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('D')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('E')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('F')->setAutoSize(true);
        
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 13
            ]
        ]);
        $oActiveSheet->setCellValue('A2', 'Khách hàng: ' . $aFilter['select_partner_name']);
        
        
        
        $iRowTableHeader = 4;
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':F' . $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Ngày phát sinh');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Phát sinh NỢ');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Phát sinh CÓ');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Kênh thanh toán');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Chi tiết');
        
        $iOffset = 5;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            
            $sData = '';
            if ( $item['created_at'] > 0 ) {
                $oDateTime = new \DateTime($item['created_at']);
                $sData = $oDateTime->format('d-m-Y');
            }
            $oActiveSheet->setCellValue('B' . $iOffset, $sData);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['amount_statement']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['amount_payment']);
            
            $sData = '';
            if ( $item['type_payment'] == 0 ) {
                $sData = "Admin";
            }
            $oActiveSheet->setCellValue('E' . $iOffset, $sData);
            
            $sData = '';
            if ( $item['amount_statement'] > 0 ) {
                if ( !empty($item['created_at']) ) {
                    $oDateTime = new \DateTime($item['created_at']);
                    $sData = 'Kỳ '. $oDateTime->format('m/Y');
                }
            }
            else {
                $sData = $item['note'];
            }
            $oActiveSheet->setCellValue('F' . $iOffset, $sData);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bang-ke-thanh-toan-du-no.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }
    
}

