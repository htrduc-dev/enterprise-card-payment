<?php
namespace HeadOffice\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class CardPartnerExport
{
    public function export($aData, $aOption)
    {
        ini_set('memory_limit', '256M');
        
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionStatus           = $aOption['optionStatus'];
        $optionPartnerType      = $aOption['optionPartnerType'];
        $optionPartnerGroup     = $aOption['optionPartnerGroup'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
                ->setLastModifiedBy('ECard')
                ->setTitle('Danh sách khách hàng');
        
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
        $oActiveSheet->getColumnDimension('P')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('Q')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('R')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('S')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('T')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('U')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('V')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('W')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('X')->setAutoSize(true);
        
        $oActiveSheet->getStyle('A1:X1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã đơn vị');
        $oActiveSheet->setCellValue('C1', 'Tên đơn vị'); 
        $oActiveSheet->setCellValue('D1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('E1', 'Tên khách hàng');
        $oActiveSheet->setCellValue('F1', 'Loại khách hàng');
        $oActiveSheet->setCellValue('G1', 'MST/CMND');
        $oActiveSheet->setCellValue('H1', 'Điện thoại');
        $oActiveSheet->setCellValue('I1', 'Thẻ trả sau');
        $oActiveSheet->setCellValue('J1', 'Thẻ trả trước');
        $oActiveSheet->setCellValue('K1', 'Tiền ký quỹ');
        $oActiveSheet->setCellValue('L1', 'Công nợ');
        $oActiveSheet->setCellValue('M1', 'Hạn mức');
        $oActiveSheet->setCellValue('N1', 'Địa chỉ ĐKKD');
        $oActiveSheet->setCellValue('O1', 'Địa chỉ xuất hóa đơn');
        $oActiveSheet->setCellValue('P1', 'Người đại diện pháp luật');
        $oActiveSheet->setCellValue('Q1', 'Email doanh nghiệp');
        $oActiveSheet->setCellValue('R1', 'Lĩnh vực kinh doanh');
        $oActiveSheet->setCellValue('S1', 'Qui mô DN theo số lao động');
        $oActiveSheet->setCellValue('T1', 'Thông tin người liên hệ');
        $oActiveSheet->setCellValue('U1', 'Email người liên hệ');
        $oActiveSheet->setCellValue('V1', 'SĐT người liên hệ');
        $oActiveSheet->setCellValue('W1', 'Địa chỉ thư tín người liên hệ');
        $oActiveSheet->setCellValue('X1', 'Ngày tạo');
        
        //$oActiveSheet->setCellValue('Y1', 'Email người liên hệ');
        //$oActiveSheet->setCellValue('Z1', 'Email người liên hệ');
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['name']);
            
            
            $sData = '';
            if ( isset($optionPartnerType[$item->partner_type]) ) {
                $sData =  $optionPartnerType[$item->partner_type];
            }
            if ( isset($optionPartnerGroup[$item->vip_type]) ) {
                $sData = $sData .' - '. $optionPartnerGroup[$item->vip_type];
            }
            $oActiveSheet->setCellValue('F'.$iOffset, $sData);
            
            $sData = '';
            if ( $item['partner_type'] == 1 ) $sData = $item['partner_cmt'];
            else $sData = $item['tax_code'];
            $oActiveSheet->getCell('G'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
            
            $oActiveSheet->getCell('H'.$iOffset)->setValueExplicit($item['tel'], DataType::TYPE_STRING);
            
            
            $oActiveSheet->setCellValue('I'.$iOffset, $item['num_card_postpaid']);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['num_card_prepaid']);
            
            $oActiveSheet->getStyle('K'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('K'.$iOffset, $item['balance']);
            
            $oActiveSheet->getStyle('L'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('L'.$iOffset, $item['partner_debt']);
            
            $oActiveSheet->getStyle('M'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('M'.$iOffset, $item['partner_limit']);
            
            $oActiveSheet->setCellValue('N'.$iOffset, $item['address']);
            $oActiveSheet->setCellValue('O'.$iOffset, $item['invoice_address']);
            $oActiveSheet->setCellValue('P'.$iOffset, $item['representative_man']);
            $oActiveSheet->setCellValue('Q'.$iOffset, $item['email']);
            $oActiveSheet->setCellValue('R'.$iOffset, $item['business_areas']);
            
            $oActiveSheet->setCellValue('S'.$iOffset, $item['partner_scale']);
            $oActiveSheet->setCellValue('T'.$iOffset, $item['contact_name']);
            $oActiveSheet->setCellValue('U'.$iOffset, $item['contact_email']);
            $oActiveSheet->setCellValue('V'.$iOffset, $item['contact_phone']);
            $oActiveSheet->setCellValue('W'.$iOffset, $item['contact_mail']);
            $oActiveSheet->setCellValue('X'.$iOffset, $item['create_date']);
            
        }
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-khach-hang.xlsx"');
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
        //$writer->save("danh-sach-khach-hang.xlsx");
        
        exit;
    }
    
    public function exportContract($aData, $aOption)
    {
        ini_set('memory_limit', '256M');
        
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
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
        $oActiveSheet->getColumnDimension('P')->setAutoSize(true);
        
        $oActiveSheet->getStyle('A1:P1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã đơn vị');
        $oActiveSheet->setCellValue('C1', 'Tên đơn vị'); 
        $oActiveSheet->setCellValue('D1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('E1', 'Mã hợp đồng');
        $oActiveSheet->setCellValue('F1', 'Khách hàng');
        $oActiveSheet->setCellValue('G1', 'Tổng số thẻ');    
        $oActiveSheet->setCellValue('H1', 'Loại thẻ');
        $oActiveSheet->setCellValue('I1', 'Ký quỹ');
        $oActiveSheet->setCellValue('J1', 'Hạn mức HĐ');
        $oActiveSheet->setCellValue('K1', 'Chính sách chiết khấu');
        $oActiveSheet->setCellValue('L1', 'NVKD quản lý');
        $oActiveSheet->setCellValue('M1', 'Ngày tạo HĐ');
        $oActiveSheet->setCellValue('N1', 'Ngày thẩm định HĐ');
        $oActiveSheet->setCellValue('O1', 'Trạng thái');
        $oActiveSheet->setCellValue('P1', 'Thời hạn thanh toán công nợ');
        
        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
            $oActiveSheet->getCell('D'.$iOffset)->setValueExplicit($item['customer_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('E'.$iOffset)->setValueExplicit($item['code'], DataType::TYPE_STRING);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['customer_name']);
            
            $oActiveSheet->setCellValue('G'.$iOffset, $item['number_card']);
            
            $sData = '';
            if ( $item['card_type'] == 1 ) {
                $sData = 'Trả trước';
            }
            else {
                $sData = 'Trả sau';
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);
            
            $oActiveSheet->getStyle('I'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('I'.$iOffset, $item['balance']);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['partner_limit']);
            
            $sData = '';
            if ($item['card_type'] == 0) {
                if ( isset($optionDiscount[$item->discount_id]) ) {
                    $sData = $optionDiscount[$item->discount_id];
                }
            }
            $oActiveSheet->setCellValue('K'.$iOffset, $sData);
            
            
            $oActiveSheet->setCellValue('L'.$iOffset, $item['agency_fullname']);
            $oActiveSheet->setCellValue('M'.$iOffset, $item['created_at']);
            
            
            $sData = '';
            if ($item['active_status'] == 1) {
                $sData = $item['process_at'];
            }
            $oActiveSheet->setCellValue('N'.$iOffset, $sData);
            
            $sData = '';
            if (isset($optionActiveStatus[$item->active_status])) {
                $sData = $optionActiveStatus[$item->active_status];
            }
            if (isset($optionUnblockStatus[$item->unblock_status])) {
                $sData = $sData .' - '. $optionUnblockStatus[$item->unblock_status];
            }
            $oActiveSheet->setCellValue('O'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('P' . $iOffset, $item['statement_payment_duedate']);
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
}

