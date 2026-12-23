<?php
namespace BusinessData\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

class CardTransExport
{
    public function one($aData, $aOption)
    {
        
        $aFilter = $aOption['filter'];
        
        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO GIAO DỊCH');
        
        $sFromDate = $aFilter['from-date'];
        $sToDate = $aFilter['to-date'];
      
        
        $iRowDate = 4;
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDate .'. Đến ngày: '. $sToDate);
        
        $iRowTableHeader = 6;
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'Mã giao dịch');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Số xe');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Họ tên lái xe');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Dịch vụ');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Ghi chú');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Thời điểm giao dịch');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $item['id']);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['taxi_code']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['taxi_serial']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['driver_name']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['driver_code']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['paid_amount']);
            
            $sData = 'Trả sau';
            if ( $item->card_type == 1 ) {
                $sData = 'Trả trước';
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('I'.$iOffset, $item['notes']);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['created_at']);
            
            $iOffset++;
        }
        
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=bc-giao-dich-the.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }
    
    public function two($aData, $aOption)
    {
        
        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];
        
        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO GIAO DỊCH');
        
        $sFromDate = $aFilter['from-date'];
        $sToDate = $aFilter['to-date'];
        
        $iRowDate = 4;
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDate .'. Đến ngày: '. $sToDate);
        
        $iRowTableHeader = 6;
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'Mã giao dịch');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Số xe');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Họ tên lái xe');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Dịch vụ');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'CN tiêu dùng');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Thời điểm giao dịch');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $item['id']);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['taxi_code']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['taxi_serial']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['driver_name']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['driver_code']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['paid_amount']);
            
            $sData = 'Trả sau';
            if ( $item->card_type == 1 ) {
                $sData = 'Trả trước';
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);

            $sData = '';
            if (isset($optionProvince[$item->driver_province_id])) {
                $sData = $optionProvince[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('I'.$iOffset, $sData);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['created_at']);
            
            $iOffset++;
        }
        
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=bc-giao-dich-the.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }
    
    public function three($aData, $aOption)
    {
        
        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];
        
        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO GIAO DỊCH');
        
        $sFromDate = $aFilter['from-date'];
        $sToDate = $aFilter['to-date'];
        
        $iRowDate = 4;
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDate .'. Đến ngày: '. $sToDate);
        
        $iRowTableHeader = 6;
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'Mã giao dịch');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Số xe');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Họ tên lái xe');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Dịch vụ');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'CN phát hành');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Thời điểm giao dịch');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $item['id']);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['taxi_code']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['taxi_serial']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['driver_name']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['driver_code']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['paid_amount']);
            
            $sData = 'Trả sau';
            if ( $item->card_type == 1 ) {
                $sData = 'Trả trước';
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);

            $sData = '';
            if (isset($optionProvince[$item->card_province_id])) {
                $sData = $optionProvince[$item->card_province_id];
            }
            $oActiveSheet->setCellValue('I'.$iOffset, $sData);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['created_at']);
            
            $iOffset++;
        }
        
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=bc-giao-dich-the.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }
}

