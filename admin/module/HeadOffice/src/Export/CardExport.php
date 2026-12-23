<?php
namespace HeadOffice\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class CardExport
{
    public function exportPostpaid($aData, $aOption)
    {
        ini_set('memory_limit', '256M');
        
        $aFilter                = $aOption['filter'];
        $optionSource           = $aOption['optionSource'];
        $optionStatus           = $aOption['optionStatus'];
        $optionUnblock          = $aOption['optionUnblock'];

        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Danh sách thẻ trả sau');
        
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
       
        
        $oActiveSheet->getStyle('A1:K1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Đơn vị');
        $oActiveSheet->setCellValue('C1', 'Số thẻ');
        $oActiveSheet->setCellValue('D1', 'Tên trên thẻ');
        $oActiveSheet->setCellValue('E1', 'Tên khách hàng');
        $oActiveSheet->setCellValue('F1', 'Hạn mức tháng');
        $oActiveSheet->setCellValue('G1', 'Hạn mức ngày');
        $oActiveSheet->setCellValue('H1', 'Dư nợ');
        $oActiveSheet->setCellValue('I1', 'Phát hành');
        $oActiveSheet->setCellValue('J1', 'Trạng thái');
        $oActiveSheet->setCellValue('K1', 'Ngày tạo');
        
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['card_name']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['customer_name']);
            
            $oActiveSheet->getStyle('F'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('F'.$iOffset, $item['card_limit']);
            
            $oActiveSheet->getStyle('G'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('G'.$iOffset, $item['card_limit_day']);
            
            $oActiveSheet->getStyle('H'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('H'.$iOffset, $item['balance']);
            
            $sData = '';
            if (isset($optionSource[$item->source])) {
                $sData = $optionSource[$item->source];
            }
            $oActiveSheet->setCellValue('I'.$iOffset, $sData);
            
            $sData = '';
            if (isset($optionStatus[$item->active_status])) {
                $sData = $optionStatus[$item->active_status];
            }
            if (isset($optionUnblock[$item->unblock_status])) {
                $sData = $sData .' - '. $optionUnblock[$item->unblock_status];
            }
            $oActiveSheet->setCellValue('J'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('K'.$iOffset, $item['create_date']);
        }
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-the-tra-sau.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 2010 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $writer = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $writer->save('php://output');
        
        exit;
    }
}

