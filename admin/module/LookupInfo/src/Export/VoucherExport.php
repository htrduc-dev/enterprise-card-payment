<?php
namespace LookupInfo\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

class VoucherExport
{
    public function trans($aData, $aOption)
    {
        
        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];
        
        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);
        
        $oSpreadsheet->setActiveSheetIndex(0);
        $activeSheet = $oSpreadsheet->getActiveSheet();
        
        
        $activeSheet->setCellValue('A1', 'STT');
        $activeSheet->setCellValue('B1', 'Mã chuyến đi');
        $activeSheet->setCellValue('C1', 'Số thẻ');
        $activeSheet->setCellValue('D1', 'Số tài');
        $activeSheet->setCellValue('E1', 'Số xe');
        $activeSheet->setCellValue('F1', 'Họ tên lái xe');
        $activeSheet->setCellValue('G1', 'Mã lái xe');
        $activeSheet->setCellValue('H1', 'ĐV phát hành');
        $activeSheet->setCellValue('I1', 'ĐV sử dụng');
        $activeSheet->setCellValue('J1', 'Số tiền');
        $activeSheet->setCellValue('K1', 'Thời điểm giao dịch');
        
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $activeSheet->setCellValue('A'.$iOffset, $stt);
            $activeSheet->setCellValue('B'.$iOffset, $item['trans_id']);
            $activeSheet->setCellValue('C'.$iOffset, $item['card_number']);
            $activeSheet->setCellValue('D'.$iOffset, $item['taxi_code']);
            $activeSheet->setCellValue('E'.$iOffset, $item['taxi_serial']);
            $activeSheet->setCellValue('F'.$iOffset, $item['driver_name']);
            $activeSheet->setCellValue('G'.$iOffset, $item['driver_code']);
            
            $sData = '';
            if ( $optionProvince[$item['card_province_id']] ) {
                $sData = $optionProvince[$item['card_province_id']];
            }
            $activeSheet->setCellValue('H'.$iOffset, $sData);
            
            $sData = '';
            if ( $optionProvince[$item['driver_province_id']] ) {
                $sData = $optionProvince[$item['driver_province_id']];
            }
            $activeSheet->setCellValue('I'.$iOffset, $sData);
            
            $activeSheet->setCellValue('J'.$iOffset, $item['voucher_amount']);
            
            $activeSheet->setCellValue('K'.$iOffset, $item['created_at']);
        }
        
        header('Content-Encoding: UTF-8');
        //header('Content-Type: text/csv; charset=utf-8' );
        header("Content-type:text/csv;charset=UTF-8");
        //header('Content-Type: application/text-csv; charset=UTF-8');
        header('Content-Disposition: attachment;filename=trans.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }
}

