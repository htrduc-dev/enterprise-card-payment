<?php
namespace CardPartner\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

class StatementExport
{
    public function exportTrans($aData, $aOption)
    {
        $aFilter            = $aOption['filter'];
        $optionProvince     = $aOption['optionProvince']; 
   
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
        $activeSheet->setCellValue('H1', 'Số tiền');
        
        $activeSheet->setCellValue('I1', 'CN phát sinh');
        $activeSheet->setCellValue('J1', 'Điểm đón');
        $activeSheet->setCellValue('K1', 'Điểm trả');
        
        $activeSheet->setCellValue('L1', 'Ghi chú');
        $activeSheet->setCellValue('M1', 'Thời điểm giao dịch');
        
        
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
            $activeSheet->setCellValue('H'.$iOffset, $item['paid_amount']);
            
            $sData = '';
            if ( isset($optionProvince[$item['driver_province_id']]) ) {
                $sData = $optionProvince[$item['driver_province_id']];
            }
            $activeSheet->setCellValue('I'.$iOffset, $sData);
            
            $sDataJ = $sDataK = '';
            if ( !empty($item['request_info']) ) {
                $aRequest = json_decode($item['request_info'], true);
                if ( !empty($aRequest['address_start']) ) {
                    $sDataJ = $aRequest['address_start'];
                }
                if ( !empty($aRequest['address_start']) ) {
                    $sDataK = $aRequest['address_end'];
                }
            }
            
            $activeSheet->setCellValue('J'.$iOffset, $sDataJ);
            $activeSheet->setCellValue('K'.$iOffset, $sDataK);
            
            $activeSheet->setCellValue('L'.$iOffset, $item['notes']);
            $activeSheet->setCellValue('M'.$iOffset, $item['created_at']);
        }
        
        header('Content-Encoding: UTF-8');
        //header('Content-Type: text/csv; charset=utf-8' );
        header("Content-type:text/csv;charset=UTF-8");
        //header('Content-Type: application/text-csv; charset=UTF-8');
        header('Content-Disposition: attachment;filename=bang-ke.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }
}

