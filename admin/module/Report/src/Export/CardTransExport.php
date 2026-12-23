<?php
namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class CardTransExport
{
    public function export($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        $optionStatus           = $aOption['optionStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('R04 - Báo cáo chi tiết giao dịch');
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO CHI TIẾT GIAO DỊCH');
        
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-datetime'];
            $sToDateTime = $aFilter['to-datetime'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
            ]
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        
        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':S'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã ĐV quản lý KH');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên ĐV quản lý KH');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Mã KH');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Mã HĐ');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'NV quản lý');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Tên in trên thẻ');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Sản phẩm');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'Mã GD');
        $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'ID cuốc xe');
        $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'Trạng thái');
        $oActiveSheet->setCellValue('P'. $iRowTableHeader, 'Loại GD');
        $oActiveSheet->setCellValue('Q'. $iRowTableHeader, 'Mã ĐV phát sinh GD');
        $oActiveSheet->setCellValue('R'. $iRowTableHeader, 'Tên ĐV phát sinh GD');
        $oActiveSheet->setCellValue('S'. $iRowTableHeader, 'Thời điểm giao dịch');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            
            $sData = '';
            if ( isset($optionProvinceCode[$item->card_province_id]) ) {
                $sData = $optionProvinceCode[$item->card_province_id];
            }
            $oActiveSheet->setCellValue('B'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvince[$item->card_province_id]) ) {
                $sData = $optionProvince[$item->card_province_id];
            }
            $oActiveSheet->setCellValue('C'.$iOffset, $sData);
            
            $oActiveSheet->getCell('D'.$iOffset)->setValueExplicit($item['customer_code'], DataType::TYPE_STRING);
            
            $sData = $item['contract_code_postpaid'];
            if ( $item['card_type'] == 1 ) {
                $sData = $item['contract_code_prepaid'];
            }
            $oActiveSheet->getCell('E'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
            
            $oActiveSheet->setCellValue('F'.$iOffset, $item['agency_fullname']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('H'.$iOffset, $item['card_name']);
            
            $sData = 'Trả sau';
            if ( $item['card_type'] == 1 ) {
                $sData = 'Trả trước';
            }
            $oActiveSheet->setCellValue('I'.$iOffset, $sData);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['paid_amount']);
            
            $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($item['taxi_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($item['driver_code'], DataType::TYPE_STRING);
            $oActiveSheet->setCellValue('M'.$iOffset, $item['id']);
            $oActiveSheet->setCellValue('N'.$iOffset, $item['trans_id']);
            
            $sData = '';
            if ( $item['status'] > 0 ) {
                $sData = 'Thành công';
            }
            elseif ( $item['status'] == 0 ) {
                $sData = 'Khởi tạo';
            }
            elseif ( $item['status'] == -1 ) {
                $sData = 'Thất bại';
            }
            $oActiveSheet->setCellValue('O'.$iOffset, $sData);
            
            $sData = '';
            if ( $item['paid_amount'] > 0 ) {
                $sData = 'Thanh toán';
            }
            else {
                $sData = 'Hoàn trả';
            }
            $oActiveSheet->setCellValue('P'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvinceCode[$item->driver_province_id]) ) {
                $sData = $optionProvinceCode[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('Q'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvince[$item->driver_province_id]) ) {
                $sData = $optionProvince[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('R'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('S'.$iOffset, $item['date_for_report']);
            
            $iOffset++;
        }
        
        /*
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=R04-bao-cao-chi-tiet-gd.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
        */
        
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="R04-bao-cao-chi-tiet-gd.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $writer = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    
    public function detailByPartner($aData, $infoPartner, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
                ->setLastModifiedBy('ECard')
                ->setTitle('BÁO CÁO CHI TIẾT GIAO DỊCH');
        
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
        
        $aStyleTotal = array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        );
        $oActiveSheet->mergeCells('A1:D1');
        $oActiveSheet->getStyle('A1:D1')->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('A1', 'Công ty Cổ phần ABC');
        
        $oActiveSheet->mergeCells('A2:D2');
        $oActiveSheet->getStyle('A2:D2')->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('A2', '64-68 Hai Bà Trưng, Phường Bến Nghé, Quận 1, Tp.HCM');
        
        $oActiveSheet->mergeCells('A3:D3');
        $oActiveSheet->getStyle('A3:D3')->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('A3', 'MST:0000000000');
        
        
        
        $iRowTitle = 5;
        $oActiveSheet->mergeCells('A' . $iRowTitle . ':I' . $iRowTitle);
        $oActiveSheet->getStyle('A' . $iRowTitle . ':I' . $iRowTitle)->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowTitle, 'BÁO CÁO CHI TIẾT GIAO DỊCH');
        
        
        $iRowDate = 6;
        $oActiveSheet->mergeCells('A' . $iRowDate . ':I' . $iRowDate);
        $oActiveSheet->getStyle('A' . $iRowDate . ':I' . $iRowDate)->applyFromArray(array(
            'font' => [
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowDate, 'Từ ngày: ' . $aFilter['from-datetime'] . '. Đến ngày: ' . $aFilter['to-datetime']);
        
        
        $iRow = 7;
        $oActiveSheet->mergeCells('A' . $iRow . ':I' . $iRow);
        $oActiveSheet->getStyle('A' . $iRow . ':I' . $iRow)->applyFromArray(array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRow, $infoPartner['name']);
        
        $iRow = 8;
        $oActiveSheet->mergeCells('A' . $iRow . ':I' . $iRow);
        $oActiveSheet->getStyle('A' . $iRow . ':I' . $iRow)->applyFromArray(array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRow, $infoPartner['address'] . ' - MST:' . $infoPartner['tax_code']);
        
        
        $iRowTableHeader = 10;
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':O' . $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A' . $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B' . $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('C' . $iRowTableHeader, 'Sản phẩm');
        $oActiveSheet->setCellValue('D' . $iRowTableHeader, 'Ngày giao dịch');
        $oActiveSheet->setCellValue('E' . $iRowTableHeader, 'Ngày đi thực tế');
        $oActiveSheet->setCellValue('F' . $iRowTableHeader, 'Ngày hiệu lực');
        $oActiveSheet->setCellValue('G' . $iRowTableHeader, 'Tên in trên thẻ');
        $oActiveSheet->setCellValue('H' . $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('I' . $iRowTableHeader, 'Biển số xe');
        $oActiveSheet->setCellValue('J' . $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('K' . $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('L' . $iRowTableHeader, 'Số giao dịch');
        $oActiveSheet->setCellValue('M' . $iRowTableHeader, 'Điểm đi');
        $oActiveSheet->setCellValue('N' . $iRowTableHeader, 'Điểm đến');
        $oActiveSheet->setCellValue('O' . $iRowTableHeader, 'Đơn vị phát sinh');
        
        $iCardId = 0;
        $iTotalAmountCard = 0;
        $iTotalAmount = 0;
        $iOffset = 11;
        $stt = 0;
        foreach ($aData as $item) {
            if ($iOffset == 11) $iCardId = $item['card_id'];
            if ($iCardId != $item['card_id']) {
                $oActiveSheet->getStyle('J' . $iOffset)->getFont()->setBold(true);
                $oActiveSheet->getStyle('J' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('J' . $iOffset, $iTotalAmountCard);
                $iTotalAmountCard = 0;
                $iCardId = $item['card_id'];
                $iOffset++;
            }
            
            $sDataE = $sDataL = $sDataM = $sDataN = '';
            if (!empty($item['request_info'])) {
                $aRequest = json_decode($item['request_info'], true);
                
                if (!empty($aRequest['time_pickup'])) {
                    $sDataE = $aRequest['time_pickup'];
                }
                
                if (!empty($aRequest['address_start'])) {
                    $sDataL = $aRequest['address_start'];
                    $sDataM = $aRequest['address_end'];
                }
                if (!empty($aRequest['address_end'])) {
                    $sDataL = $sDataL .' - '. $aRequest['address_end'];
                    $sDataN = $aRequest['address_end'];
                }
            }
            
            $stt++;
            $iTotalAmountCard = $iTotalAmountCard + $item['paid_amount'];
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('C' . $iOffset, 'ECARD TRẢ SAU');
            $oActiveSheet->setCellValue('D' . $iOffset, $item['created_at']);
            $oActiveSheet->setCellValue('E' . $iOffset, $sDataE);
            $oActiveSheet->setCellValue('F' . $iOffset, $item['date_for_report']);
            $oActiveSheet->setCellValue('G' . $iOffset, $item['card_name']);
            
            $oActiveSheet->getCell('H' . $iOffset)->setValueExplicit($item['taxi_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('I' . $iOffset)->setValueExplicit($item['taxi_serial'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('J' . $iOffset)->setValueExplicit($item['driver_code'], DataType::TYPE_STRING);
            
            $oActiveSheet->getStyle('K'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('K' . $iOffset, $item['paid_amount']);
            
            $oActiveSheet->setCellValue('L' . $iOffset, $item['id']);
            $oActiveSheet->setCellValue('M' . $iOffset, $sDataM);
            $oActiveSheet->setCellValue('N' . $iOffset, $sDataN);
            
            $sData = '';
            if (isset($optionProvinceCode[$item->driver_province_id])) {
                $sData = $optionProvinceCode[$item->driver_province_id];
            }
            if (isset($optionProvince[$item->driver_province_id])) {
                $sData = $sData . "-" . $optionProvince[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('O' . $iOffset, $sData);
            
            $iTotalAmount = $iTotalAmount + $item['paid_amount'];
            $iOffset++;
        }
        
        // Tổng của thẻ cuối cùng
        if ($iTotalAmountCard > 0) {
            $oActiveSheet->getStyle('J' . $iOffset)->getFont()->setBold(true);
            $oActiveSheet->setCellValue('J' . $iOffset, $iTotalAmountCard);
        }
        
        $sFilename = $infoPartner['contract_code'] ."_". $infoPartner['contract_code_cms'] ."_". $infoPartner['name'] .".xlsx";
        
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'. $sFilename .'"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $writer = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
        
    }
    
    
    public function detailPartner($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        $optionStatus           = $aOption['optionStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BC CHI TIẾT DOANH THU KHÁCH HÀNG (R08)');
        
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
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO CHI TIẾT GIAO DỊCH');
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-datetime'];
            $sToDateTime = $aFilter['to-datetime'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        
        $iRowTableHeader = 6;
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'NV quản lý');
        $oActiveSheet->setCellValue('c'. $iRowTableHeader, 'Mã KH');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Mã HĐ');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Tên in trên thẻ');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Tên khách hàng');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Mã ĐV quản lý KH');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Tên ĐV quản lý KH');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'Mã ĐV Phát sinh GD');
        $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'Tên ĐV Phát sinh GD');
        $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'Mã GD');
        $oActiveSheet->setCellValue('P'. $iRowTableHeader, 'ID cuốc xe');
        $oActiveSheet->setCellValue('Q'. $iRowTableHeader, 'Thời điểm giao dịch');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['agency_fullname']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['customer_code']);
            
            $sData = $item['contract_code_postpaid'];
            if ( $item['card_type'] == 1 ) {
                $sData = $item['contract_code_prepaid'];
            }
            $oActiveSheet->setCellValue('D'.$iOffset, $sData);
            
            
            $oActiveSheet->setCellValue('E'.$iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['card_name']);
            $oActiveSheet->setCellValue('G'.$iOffset, $item['card_partner_name']);
            
            $sData = '';
            if ( isset($optionProvinceCode[$item->card_province_id]) ) {
                $sData = $optionProvinceCode[$item->card_province_id];
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvince[$item->card_province_id]) ) {
                $sData = $optionProvince[$item->card_province_id];
            }
            $oActiveSheet->setCellValue('I'.$iOffset, $sData);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['paid_amount']);
            
            $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($item['taxi_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($item['driver_code'], DataType::TYPE_STRING);
            
            $sData = '';
            if ( isset($optionProvinceCode[$item->driver_province_id]) ) {
                $sData = $optionProvinceCode[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('M'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvince[$item->driver_province_id]) ) {
                $sData = $optionProvince[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('N'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('O'.$iOffset, $item['id']);
            $oActiveSheet->setCellValue('P'.$iOffset, $item['trans_id']);
            $oActiveSheet->setCellValue('Q'.$iOffset, $item['date_for_report']);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="R08-bcct-doanh-thu-khach-hang.xlsx"');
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
    
    public function detailDebt($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        $optionStatus           = $aOption['optionStatus'];
        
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
        $oActiveSheet->getColumnDimension('M')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('N')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('O')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('P')->setAutoSize(true);
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO CHI TIẾT GIAO DỊCH');
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-datetime'];
            $sToDateTime = $aFilter['to-datetime'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => [
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        $iRowTableHeader = 6;
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã GD');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'ID cuốc xe');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Số hợp đồng');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Tên KH');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Mã đơn vị');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Tên đơn vị');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Tự thu');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Nhờ thu');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Thu hộ');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'Thời điểm giao dịch');
        $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'Mã ĐV đối chiếu');
        $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'Tên ĐV đối chiếu');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['id']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['trans_id']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['contract_code_postpaid']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['card_partner_name']);
            $oActiveSheet->setCellValue('F'.$iOffset, $item['card_number']);
            
            $sData = '';
            $iReportProvinceId = $item['report_province_id'];
            if ( isset($optionProvinceCode[$iReportProvinceId]) ) {
                $sData = $optionProvinceCode[$iReportProvinceId];
            }
            $oActiveSheet->setCellValue('G'.$iOffset, $sData);
            
            
            $sData = '';
            if ( isset($optionProvince[$iReportProvinceId]) ) {
                $sData = $optionProvince[$iReportProvinceId];
            }
            $oActiveSheet->setCellValue('H'.$iOffset, $sData);
            
            $oActiveSheet->getStyle('I'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('I'.$iOffset, $item['amount_tuthu']);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['amount_nhothu']);
            
            $oActiveSheet->getStyle('K'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('K'.$iOffset, $item['amount_thuho']);
            
            
            $oActiveSheet->setCellValue('L'.$iOffset, $item['created_at']);
            
            $sData = '';
            $iRefProvinceId = $item['ref_province_id'];
            if ( isset($optionProvinceCode[$iRefProvinceId]) ) {
                $sData = $optionProvinceCode[$iRefProvinceId];
            }
            $oActiveSheet->setCellValue('M'.$iOffset, $sData);
            
            $sData = '';
            if ( isset($optionProvince[$iRefProvinceId]) ) {
                $sData = $optionProvince[$iRefProvinceId];
            }
            $oActiveSheet->setCellValue('N'.$iOffset, $sData);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="R10A-bao-cao-chi-tiet-gd.xlsx"');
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
    
    public function totalCardPostpaid($aData, $aOption)
    {
        
        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BC TỔNG HỢP CÔNG NỢ THẺ TRẢ SAU');
        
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
        
        $oActiveSheet->mergeCells('A2:I2');
        $oActiveSheet->getStyle('A2:I2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO TỔNG HỢP CÔNG NỢ THẺ TRẢ SAU');
        
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-datetime'];
            $sToDateTime = $aFilter['to-datetime'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':I'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':I'. $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':L'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã đơn vị');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên đơn vị');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Tự thu');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Nhờ thu');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Thu hộ');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Phí thu hộ');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Phí thẻ');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Phải thu');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Phải trả');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Doanh thu xe');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'Doanh thu khách hàng');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);  
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']); 
            
            $oActiveSheet->getStyle('D' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('D'.$iOffset, $item['tu_thu']);
            
            $oActiveSheet->getStyle('E' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('E'.$iOffset, $item['nho_thu']);
            
            $oActiveSheet->getStyle('F' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('F'.$iOffset, $item['thu_ho']);
            
            $oActiveSheet->getStyle('G' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('G'.$iOffset, $item['phi_thu_ho']);
            
            $oActiveSheet->getStyle('H' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('H'.$iOffset, $item['phi_the']);
            
            $oActiveSheet->getStyle('I' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('I'.$iOffset, $item['phai_thu']);
            
            $oActiveSheet->getStyle('J' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['phai_tra']);
            
            $oActiveSheet->getStyle('K' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('K'.$iOffset, $item['doanh_thu_xe']);
            
            $oActiveSheet->getStyle('L' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('L'.$iOffset, $item['doanh_thu_khach_hang']);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="R09A-bcth-cong-no-the-tra-sau.xlsx"');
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
    
    public function province($aData, $aOption)
    {
        
        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('ĐỐI SOÁT GIAO DỊCH');
        
        $oSpreadsheet->setActiveSheetIndex(0);
        $oActiveSheet = $oSpreadsheet->getActiveSheet();
        
        $oActiveSheet->getColumnDimension('A')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('B')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('C')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('D')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('E')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('F')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('G')->setAutoSize(true);
        
        $oActiveSheet->mergeCells('A2:G2');
        $oActiveSheet->getStyle('A2:G2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A2', 'ĐỐI SOÁT GIAO DỊCH');
        
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-datetime'];
            $sToDateTime = $aFilter['to-datetime'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':G'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':G'. $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':G'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã đơn vị');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên đơn vị');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Số lượng giao dịch');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Tổng GD thanh toán');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Thẻ trả sau');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Thẻ trả trước');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
            
            $oActiveSheet->getStyle('D' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('D'.$iOffset, $item['total_record']);
            
            $oActiveSheet->getStyle('E' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('E'.$iOffset, $item['total_amount']);
            
            $oActiveSheet->getStyle('F' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('F'.$iOffset, $item['total_amount_postpaid']);
            
            $oActiveSheet->getStyle('G' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('G'.$iOffset, $item['total_amount_prepaid']);
            
            $iOffset++;
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="doi-soat-giao-dich.xlsx"');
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
    
    
    public function exportOffline($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        $optionStatus           = $aOption['optionStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
        ->setLastModifiedBy('ECard')
        ->setTitle('Báo cáo chi tiết giao dịch offline');
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO CHI TIẾT GIAO DỊCH OFFLINE');
        
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-date'];
            $sToDateTime = $aFilter['to-date'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
            ]
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        
        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':O'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã ĐV');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên ĐV');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'GD gốc');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Số xe');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'Họ tên lái xe');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Dịch vụ');
        $oActiveSheet->setCellValue('L'. $iRowTableHeader, 'NV thực hiện');
        $oActiveSheet->setCellValue('M'. $iRowTableHeader, 'Ghi chú');
        $oActiveSheet->setCellValue('N'. $iRowTableHeader, 'Thời điểm giao dịch');
        $oActiveSheet->setCellValue('O'. $iRowTableHeader, 'Trạng thái');
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['trans_id']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['card_number']);
            
            $oActiveSheet->getCell('F'.$iOffset)->setValueExplicit($item['taxi_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('G'.$iOffset)->setValueExplicit($item['taxi_serial'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('H'.$iOffset)->setValueExplicit($item['driver_name'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('I'.$iOffset)->setValueExplicit($item['driver_code'], DataType::TYPE_STRING);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J'.$iOffset, $item['amount']);
            
            $sData = 'Trả sau';
            if ($item->card_type == 1) {
                $sData = 'Trả trước';
            }
            $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
            $oActiveSheet->getCell('L'.$iOffset)->setValueExplicit($item['created_fullname'], DataType::TYPE_STRING);
            $oActiveSheet->setCellValue('M'.$iOffset, $item['notes']);
            $oActiveSheet->setCellValue('N'.$iOffset, $item['created_at']);
            
            $sData = '';
            if (isset($optionStatus[$item->approved])) {
                $sData = $optionStatus[$item->approved];
            }
            $oActiveSheet->setCellValue('O'.$iOffset, $sData);
            
            $iOffset++;
        }
        
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bao-cao-chi-tiet-gd-offline.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $writer = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    
    public function exportRefund($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        $optionStatus           = $aOption['optionStatus'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
        ->setLastModifiedBy('ECard')
        ->setTitle('Báo cáo chi tiết giao dịch hoàn trả');
        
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
        
        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO CHI TIẾT GIAO DỊCH HOÀN TRẢ');
        
        
        $iRowDate = 4;
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('d-m-Y H:i:s');
            }
            
            if (!empty($aDateRange[1])) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('d-m-Y H:i:s');
            }
        }
        else {
            $sFromDateTime = $aFilter['from-date'];
            $sToDateTime = $aFilter['to-date'];
        }
        $oActiveSheet->mergeCells('A'. $iRowDate .':F'. $iRowDate);
        $oActiveSheet->getStyle('A'. $iRowDate .':F'. $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
            ]
        ));
        $oActiveSheet->setCellValue('A'. $iRowDate, 'Từ ngày: '. $sFromDateTime .'. Đến ngày: '. $sToDateTime);
        
        
        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A'. $iRowTableHeader .':K'. $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A'. $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B'. $iRowTableHeader, 'Mã ĐV');
        $oActiveSheet->setCellValue('C'. $iRowTableHeader, 'Tên ĐV');
        $oActiveSheet->setCellValue('D'. $iRowTableHeader, 'Mã giao dịch');
        $oActiveSheet->setCellValue('E'. $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('F'. $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('G'. $iRowTableHeader, 'Dịch vụ');
        $oActiveSheet->setCellValue('H'. $iRowTableHeader, 'NV thực hiện');
        $oActiveSheet->setCellValue('I'. $iRowTableHeader, 'Ghi chú');
        $oActiveSheet->setCellValue('J'. $iRowTableHeader, 'Thời điểm giao dịch');
        $oActiveSheet->setCellValue('K'. $iRowTableHeader, 'Trạng thái');
       
        
        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;
            
            $oActiveSheet->setCellValue('A'.$iOffset, $stt);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['trans_id']);
            $oActiveSheet->getCell('E'.$iOffset)->setValueExplicit($item['card_number'], DataType::TYPE_STRING);
            
            $oActiveSheet->getStyle('F'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('F'.$iOffset, $item['amount']);
            
            $sData = 'Trả sau';
            if ( $item['card_type'] == 1 ) {
                $sData = 'Trả trước';
            }
            $oActiveSheet->setCellValue('G'.$iOffset, $sData);
            
            $oActiveSheet->setCellValue('H'.$iOffset, $item['created_fullname']);
            $oActiveSheet->setCellValue('I'.$iOffset, $item['note']);
            $oActiveSheet->setCellValue('J'.$iOffset, $item['created_at']);
            
            $sData = '';
            if (isset($optionStatus[$item->status])) {
                $sData = $optionStatus[$item->status];
            }
            $oActiveSheet->getCell('K'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
            
            $iOffset++;
        }
        
        
        $oSpreadsheet->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bao-cao-chi-tiet-gd-hoan-tra.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');
        
        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0
        
        $writer = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
}

