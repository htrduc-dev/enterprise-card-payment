<?php
namespace CardPartner\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

class CardPartnerExport
{
    
    public function invoice($aData)
    {
        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);
        
        $oSpreadsheet->setActiveSheetIndex(0);
        $activeSheet = $oSpreadsheet->getActiveSheet();
        
        
        $activeSheet->setCellValue('A1', 'STT');
        $activeSheet->setCellValue('B1', 'Tên');
        $activeSheet->setCellValue('C1', 'Mã số thuế');
        $activeSheet->setCellValue('D1', 'Địa chỉ');
        $activeSheet->setCellValue('E1', 'Công nợ');
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $activeSheet->setCellValue('A'.$iOffset, $stt);
            $activeSheet->setCellValue('B'.$iOffset, $item['name']);
            $activeSheet->setCellValue('C'.$iOffset, $item['invoice_tax_code']);
            $activeSheet->setCellValue('D'.$iOffset, $item['invoice_address']);
            $activeSheet->setCellValue('E'.$iOffset, $item['partner_debt']);
        }
        
        header('Content-Encoding: UTF-8');
        //header('Content-Type: text/csv; charset=utf-8' );
        header("Content-type:text/csv;charset=UTF-8");
        //header('Content-Type: application/text-csv; charset=UTF-8');
        header('Content-Disposition: attachment;filename=invoice.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }
    
    
}

