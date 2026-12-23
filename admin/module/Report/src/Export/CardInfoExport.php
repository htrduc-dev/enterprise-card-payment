<?php
namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class CardInfoExport
{
    public function export($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        $optionSource           = $aOption['optionSource'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BÁO CÁO CHI TIẾT SỐ LƯỢNG THẺ TRẢ SAU THEO THÔNG TIN KHÁCH HÀNG');
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO CHI TIẾT SỐ LƯỢNG THẺ TRẢ SAU THEO THÔNG TIN KHÁCH HÀNG');
        
        
        $iRowTableHeader = 4;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':R'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã ĐV');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên đơn vị');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Mã khách hàng');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Số hợp đồng');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Khách hàng');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Tổng hạn mức được cấp');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Tên in trên thẻ');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Hạn mức tháng');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Kênh tạo thẻ');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'NV quản lý');
        $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'Trạng thái');
        $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'NV thao tác');
        $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'Ngày thao tác');
        $oActiveSheet->setCellValue('P'. $iRowTableHeader, 'Lý do');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            
            $sData = '';
            if ( isset($optionProvinceCode[$item->province_id]) ) {
                $sData = $optionProvinceCode[$item->province_id];
            }
            $oActiveSheet->setCellValue('B'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvince[$item->province_id]) ) {
                $sData = $optionProvince[$item->province_id];
            }
            $oActiveSheet->setCellValue('C'.$iOffset, $sData);
            
            
            $oActiveSheet->setCellValue('D'.$iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['contract_code_postpaid']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['card_partner_name']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['partner_limit']);
            $oActiveSheet->setCellValue('H'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('I'.$iOffset, $item['card_name']);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['card_limit']);
            
            $sData = '';
            if (isset($optionSource[$item['source']])) {
                $sData = $optionSource[$item['source']];
            }
            $oActiveSheet->setCellValue('K'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('L'.$iOffset, $item['agency_fullname']);
            
            $sData = 'Inactive';
            if ( $item['active_status'] == 1 ) {
                if ($item['unblock_status'] == 0) {
                    $sData = 'Locked';
                } elseif ($item['unblock_status'] == 1) {
                    $sData = 'Normal';
                } elseif ($item['unblock_status'] == 2) {
                    $sData = 'Closed';
                } elseif ($item['unblock_status'] == 3) {
                    $sData = 'Expired';
                }
            }
            $oActiveSheet->setCellValue('M'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('N'.$iOffset, $item['agency_process']);
            $oActiveSheet->setCellValue('O'.$iOffset, $item['process_at']);
            $oActiveSheet->setCellValue('P'.$iOffset, $item['notes']);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-the.xlsx"');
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

