<?php

namespace CardPartner\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;


class CPContractExport
{
    public function export($aData, $aOption)
    {
        ini_set('memory_limit', '256M');
        
        $optionDiscount         = $aOption['optionDiscount'];
        $optionActiveStatus     = $aOption['optionActiveStatus'];
        $optionUnblockStatus    = $aOption['optionUnblockStatus'];

        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Danh sách hợp đồng');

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

        $oActiveSheet->getStyle('A1:O1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('C1', 'Mã hợp đồng');
        $oActiveSheet->setCellValue('D1', 'Khách hàng');
        $oActiveSheet->setCellValue('E1', 'Tổng số thẻ');
        $oActiveSheet->setCellValue('F1', 'Loại thẻ');
        $oActiveSheet->setCellValue('G1', 'Ký quỹ');
        $oActiveSheet->setCellValue('H1', 'Hạn mức HĐ');
        $oActiveSheet->setCellValue('I1', 'Chính sách chiết khấu');
        $oActiveSheet->setCellValue('J1', 'NVKD quản lý');
        $oActiveSheet->setCellValue('K1', 'Nhập liệu');
        $oActiveSheet->setCellValue('L1', 'Ngày tạo HĐ');
        $oActiveSheet->setCellValue('M1', 'Ngày thẩm định HĐ');
        $oActiveSheet->setCellValue('N1', 'Trạng thái');
        $oActiveSheet->setCellValue('O1', 'Thời hạn thanh toán công nợ');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->getCell('B' . $iOffset)->setValueExplicit($item['customer_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('C' . $iOffset)->setValueExplicit($item['code'], DataType::TYPE_STRING);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['customer_name']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['number_card']);
            $sData = '';
            if ($item['card_type'] == 1) {
                $sData = 'Trả trước';
            } else {
                $sData = 'Trả sau';
            }
            $oActiveSheet->setCellValue('F' . $iOffset, $sData);

            $oActiveSheet->getStyle('G' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('G' . $iOffset, $item['balance']);

            $oActiveSheet->getStyle('H' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('H' . $iOffset, $item['partner_limit']);

            $sData = '';
            if ($item['card_type'] == 0) {
                if (isset($optionDiscount[$item->discount_id])) {
                    $sData = $optionDiscount[$item->discount_id];
                }
            }
            $oActiveSheet->setCellValue('I' . $iOffset, $sData);
            $oActiveSheet->setCellValue('J' . $iOffset, $item['agency_fullname']);

            $sData = '';
            if ($item['import_id'] > 0) {
                $sData = 'File';
            } else {
                $sData = 'Manual';
            }
            $oActiveSheet->setCellValue('K' . $iOffset, $sData);
            $oActiveSheet->setCellValue('L' . $iOffset, $item['created_at']);


            $sData = '';
            if ($item['active_status'] == 1) {
                $sData = $item['process_at'];
            }
            $oActiveSheet->setCellValue('M' . $iOffset, $sData);

            $sData = '';
            if (isset($optionActiveStatus[$item->active_status])) {
                $sData = $optionActiveStatus[$item->active_status];
            }
            if (isset($optionUnblockStatus[$item->unblock_status])) {
                $sData = $sData . ' - ' . $optionUnblockStatus[$item->unblock_status];
            }
            $oActiveSheet->setCellValue('N' . $iOffset, $sData);
            
            $oActiveSheet->setCellValue('O' . $iOffset, $item['statement_payment_duedate']);
        }

        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-hop-dong.xlsx"');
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
    
    public function reqUpdContract($aData, $aOption)
    {
        ini_set('memory_limit', '256M');
        
        $optionStatus       = $aOption['optionStatus'];
        $optionDiscount     = $aOption['optionDiscount'];
        
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Data');
        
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
        $oActiveSheet->setCellValue('B1', 'Mã hợp đồng');
        $oActiveSheet->setCellValue('C1', 'Chính sách chiết khấu');
        $oActiveSheet->setCellValue('D1', 'Hạn mức');
        $oActiveSheet->setCellValue('E1', 'Ký quỹ');
        $oActiveSheet->setCellValue('F1', 'Trạng thái');
        $oActiveSheet->setCellValue('G1', 'Ngày tạo');
        $oActiveSheet->setCellValue('H1', 'Người tạo');
        $oActiveSheet->setCellValue('I1', 'Ngày duyệt');
        $oActiveSheet->setCellValue('J1', 'Người duyệt');
        $oActiveSheet->setCellValue('K1', 'Ghi chú');
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->getCell('B' . $iOffset)->setValueExplicit($item['contract_code'], DataType::TYPE_STRING);
            
            $sData = '';
            if (isset($optionDiscount[$item->discount_id])) {
                $sData = $optionDiscount[$item->discount_id];
            }
            $oActiveSheet->getCell('C' . $iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
            
            $oActiveSheet->getStyle('D' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('D' . $iOffset, $item['limit']);
            
            $oActiveSheet->getStyle('E' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('E' . $iOffset, $item['balance']);
            
            $sData = '';
            if ( isset($optionStatus[$item->status]) ) {
                $sData = $optionStatus[$item->status];
            }
            $oActiveSheet->setCellValue('F' . $iOffset, $sData);
            
            $oActiveSheet->setCellValue('G' . $iOffset, $item['created_at']);
            $oActiveSheet->setCellValue('H' . $iOffset, $item['agency_creator']);
            $oActiveSheet->setCellValue('I' . $iOffset, $item['handled_at']);
            $oActiveSheet->setCellValue('J' . $iOffset, $item['agency_handler']);
            $oActiveSheet->setCellValue('K' . $iOffset, $item['notes']);
        }
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="du-lieu.xlsx"');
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
