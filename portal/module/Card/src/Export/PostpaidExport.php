<?php

namespace Card\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class PostpaidExport
{
    public function export($aData, $aOption)
    {
        $aFilter = $aOption['filter'];
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->setActiveSheetIndex(0);
        $activeSheet = $oSpreadsheet->getActiveSheet();
        
        $activeSheet->getColumnDimension('A')->setAutoSize(true);
        $activeSheet->getColumnDimension('B')->setAutoSize(true);
        $activeSheet->getColumnDimension('C')->setAutoSize(true);
        $activeSheet->getColumnDimension('D')->setAutoSize(true);
        $activeSheet->getColumnDimension('E')->setAutoSize(true);
        $activeSheet->getColumnDimension('F')->setAutoSize(true);
        $activeSheet->getColumnDimension('G')->setAutoSize(true);
        $activeSheet->getColumnDimension('H')->setAutoSize(true);
        $activeSheet->getColumnDimension('I')->setAutoSize(true);
        $activeSheet->getColumnDimension('J')->setAutoSize(true);

        $activeSheet->setCellValue('A1', 'STT');
        $activeSheet->setCellValue('B1', 'Thẻ');
        $activeSheet->setCellValue('C1', 'SĐT chủ thẻ');
        $activeSheet->setCellValue('D1', 'Tên in trên thẻ');
        $activeSheet->setCellValue('E1', 'Hạn mức tháng');
        $activeSheet->setCellValue('F1', 'Hạn mức ngày');
        $activeSheet->setCellValue('G1', 'Dư nợ');
        $activeSheet->setCellValue('H1', 'Ngày phát hành');
        $activeSheet->setCellValue('I1', 'Ngày hết hạn');
        $activeSheet->setCellValue('J1', 'Trạng thái');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $activeSheet->setCellValue('A' . $iOffset, $stt);
            $activeSheet->setCellValue('B' . $iOffset, $item['card_number']);
            $activeSheet->setCellValue('C' . $iOffset, $item['mobile']);
            $activeSheet->setCellValue('D' . $iOffset, $item['card_name']);
            
            $activeSheet->getStyle('E'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $activeSheet->setCellValue('E' . $iOffset, $item['card_limit']);
            
            $activeSheet->getStyle('F'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $activeSheet->setCellValue('F' . $iOffset, $item['card_limit_day']);
            
            $activeSheet->getStyle('G'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $activeSheet->setCellValue('G' . $iOffset, $item['balance']);
            
            $activeSheet->setCellValue('H' . $iOffset, $item['issued_date']);
            $activeSheet->setCellValue('I' . $iOffset, $item['expiry_date']);

            if ($item->unblock_status == 1) {
                $activeSheet->setCellValue('J' . $iOffset, 'Đang mở');
            } else {
                $activeSheet->setCellValue('J' . $iOffset, 'Đang khóa');
            }
        }
    
        /*
        $oCsvWriter = new Csv($oSpreadsheet);
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=the-tra-sau.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
        */
        
        $oSpreadsheet->getActiveSheet()->setTitle('Report');
        $oSpreadsheet->getActiveSheet()->setAutoFilter($oSpreadsheet->getActiveSheet()->calculateWorksheetDimension());
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($oSpreadsheet);
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($oSpreadsheet, "Xlsx");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="the-tra-sau.xlsx"');
        $writer->save("php://output");
        exit();
    }
    
    public function cardPayTrans($aData, $aOption)
    {
        $aFilter                    = $aOption['filter'];
        $optionProvince             = $aOption['optionProvince'];
        $optionPartnerDepartment    = $aOption['optionPartnerDepartment'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('GIAO DỊCH TRẢ SAU');
        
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
        
        $iRowTitle = 2;
        $oActiveSheet->mergeCells('A' . $iRowTitle . ':I' . $iRowTitle);
        $oActiveSheet->getStyle('A' . $iRowTitle . ':I' . $iRowTitle)->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowTitle, 'GIAO DỊCH TRẢ SAU');
        
        
        $sFromDate = $sToDate = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('d-m-Y');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDate = new \DateTime($aDateRange[1]);
                $oToDate->modify("-1 second");
                $sToDate = $oToDate->format('d-m-Y');
            }
        } else {
            $sFromDate = $aFilter['from-date'];
            $sToDate = $aFilter['to-date'];
        }
        
        $iRowDate = 4;
        $oActiveSheet->mergeCells('A' . $iRowDate . ':I' . $iRowDate);
        $oActiveSheet->getStyle('A' . $iRowDate . ':I' . $iRowDate)->applyFromArray(array(
            'font' => [
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowDate, 'Từ ngày: ' . $sFromDate . '. Đến ngày: ' . $sToDate);
        
        
        
        
        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':L' . $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A' . $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B' . $iRowTableHeader, 'Mã giao dịch');
        $oActiveSheet->setCellValue('C' . $iRowTableHeader, 'Tên nhân viên');
        $oActiveSheet->setCellValue('D' . $iRowTableHeader, 'Số tiền thanh toán');
        $oActiveSheet->setCellValue('E' . $iRowTableHeader, 'Lộ trình');
        $oActiveSheet->setCellValue('F' . $iRowTableHeader, 'Thẻ');
        $oActiveSheet->setCellValue('G' . $iRowTableHeader, 'Tỉnh thành');
        $oActiveSheet->setCellValue('H' . $iRowTableHeader, 'Phòng ban');
        $oActiveSheet->setCellValue('I' . $iRowTableHeader, 'SĐT App');
        $oActiveSheet->setCellValue('J' . $iRowTableHeader, 'Loại GD');
        $oActiveSheet->setCellValue('K' . $iRowTableHeader, 'Ref no');
        $oActiveSheet->setCellValue('L' . $iRowTableHeader, 'Thời điểm GD');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            
            $stt++;
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            
            if ( (int)$item['trans_id'] > 0 ) {
                $sData = $item['id'] ."\n". $item['trans_id'];
            }
            else {
                $sData = $item['id'] ."\nTT Offline";
            }
            $oActiveSheet->setCellValue('B' . $iOffset, $sData);
            $oActiveSheet->getStyle('B' . $iOffset)->getAlignment()->setWrapText(true);
            
          
            $oActiveSheet->setCellValue('C' . $iOffset, $item['staff_name']);
            
            $oActiveSheet->getStyle('D'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('D' . $iOffset, $item['paid_amount']);
            
            $sData = '';
            if ( !empty($item['request_info']) ) {
                $aRequestInfo = json_decode($item['request_info'], true);
                if ( !empty($aRequestInfo['address_start']) ) {
                    $sData = "- ". $aRequestInfo['address_start'];
                }
                if ( !empty($aRequestInfo['address_end']) ) {
                    $sData = $sData ."\n-". $aRequestInfo['address_end'];
                }
            }
            $oActiveSheet->setCellValue('E' . $iOffset, $sData);
            $oActiveSheet->getStyle('E' . $iOffset)->getAlignment()->setWrapText(true);
            
            $sData = $item['card_number'] ."\n". $item['card_mobile'];
            $oActiveSheet->getCell('F' . $iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
          
            $sData = '';
            if (isset($optionProvince[$item['driver_province_id']])) {
                $sData = $optionProvince[$item['driver_province_id']];
            }
            $oActiveSheet->setCellValue('G' . $iOffset, $sData);
            
            $sData = '';
            if (isset($optionPartnerDepartment[$item['department_id']])) {
                $sData = $optionPartnerDepartment[$item['department_id']];
            }
            $oActiveSheet->setCellValue('H' . $iOffset, $sData);
            
            $oActiveSheet->getCell('I' . $iOffset)->setValueExplicit($item['client_phone'], DataType::TYPE_STRING);
            
            if ( $item['paid_amount'] > 0 ) {
                $sData = 'Thanh toán';
            }
            else {
                $sData = 'Hoàn trả';
            }
            $oActiveSheet->setCellValue('J' . $iOffset, $sData);
            
            $oActiveSheet->setCellValue('K' . $iOffset, $item['ref_no']);
            $oActiveSheet->setCellValue('L' . $iOffset, $item['created_at']);
            
            $iOffset++;
        }
        
        $sFilename = "giao-dich-the-tra-sau.xlsx";
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'. $sFilename .'"');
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
