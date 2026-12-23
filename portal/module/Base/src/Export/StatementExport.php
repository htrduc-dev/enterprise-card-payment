<?php

namespace Base\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;

class StatementExport
{
    public function exportTrans($aData, $aOption)
    {
        $aFilter = $aOption['filter'];
        $optionPartnerDepartment = $aOption['optionPartnerDepartment'];
        $optionProvince = $aOption['optionProvince'];

        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);
        $oSpreadsheet->setActiveSheetIndex(0);
        $activeSheet = $oSpreadsheet->getActiveSheet();

        $activeSheet->setCellValue('A1', 'STT');
        $activeSheet->setCellValue('B1', 'Mã chuyến đi');
        $activeSheet->setCellValue('C1', 'Số thẻ');
        $activeSheet->setCellValue('D1', 'Tên chủ thẻ');
        $activeSheet->setCellValue('E1', 'SĐT thẻ');
        $activeSheet->setCellValue('F1', 'Phòng ban');

        $activeSheet->setCellValue('G1', 'Số tài');
        $activeSheet->setCellValue('H1', 'Số xe');
        $activeSheet->setCellValue('I1', 'Họ tên lái xe');
        $activeSheet->setCellValue('J1', 'Mã lái xe');
        $activeSheet->setCellValue('K1', 'Số tiền');
        $activeSheet->setCellValue('L1', 'Ghi chú');
        $activeSheet->setCellValue('M1', 'Thời điểm giao dịch');
        $activeSheet->setCellValue('N1', 'Tỉnh thành');
        $activeSheet->setCellValue('O1', 'Lộ trình');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $activeSheet->setCellValue('A' . $iOffset, $stt);
            $activeSheet->setCellValue('B' . $iOffset, $item['trans_id']);
            $activeSheet->setCellValue('C' . $iOffset, $item['card_number']);
            $activeSheet->setCellValue('D' . $iOffset, $item['card_name']);
            $activeSheet->setCellValue('E' . $iOffset, $item['card_mobile']);

            $department = '';
            if (isset($optionPartnerDepartment[$item['department_id']])) {
                $department = $optionPartnerDepartment[$item['department_id']];
            } else {
                $department = 'Chưa khai báo';
            }
            $activeSheet->setCellValue('F' . $iOffset, $department);

            $activeSheet->setCellValue('G' . $iOffset, $item['taxi_code']);
            $activeSheet->setCellValue('H' . $iOffset, $item['taxi_serial']);
            $activeSheet->setCellValue('I' . $iOffset, $item['driver_name']);
            $activeSheet->setCellValue('J' . $iOffset, $item['driver_code']);
            $activeSheet->setCellValue('K' . $iOffset, $item['paid_amount']);
            $activeSheet->setCellValue('L' . $iOffset, $item['notes']);
            $activeSheet->setCellValue('M' . $iOffset, $item['created_at']);
            $driver_province = '';

            // echo "<pre>";
            // print_r($optionProvince);
            // echo "</pre>";
            // exit();

            if (isset($optionProvince[$item['driver_province_id']])) {
                $driver_province = $optionProvince[$item['driver_province_id']];
            }



            $activeSheet->setCellValue('N' . $iOffset, $driver_province);

            $address_start = '';
            $address_end = '';
            $decode = json_decode($item->request_info, true);
            if (isset($decode)) {
                $address_start = $decode['address_start'];
                $address_end = $decode['address_end'];
            }
            $activeSheet->setCellValue('O' . $iOffset,  $address_start . '; ' . $address_end);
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
    
    public function exportDetailStatement($aData, $infoStatement, $aOption)
    {
        $aFilter            = $aOption['filter'];
        $optionProvince     = $aOption['optionProvince'];
        $optionProvinceCode = $aOption['optionProvinceCode'];
        
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BẢNG KÊ SỬ DỤNG DỊCH VỤ');
        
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
        $oActiveSheet->setCellValue('A' . $iRowTitle, 'BẢNG KÊ SỬ DỤNG DỊCH VỤ');
        
        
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
        
        $iRowDate = 6;
        $oActiveSheet->mergeCells('A' . $iRowDate . ':I' . $iRowDate);
        $oActiveSheet->getStyle('A' . $iRowDate . ':I' . $iRowDate)->applyFromArray(array(
            'font' => [
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowDate, 'Từ ngày: ' . $sFromDate . '. Đến ngày: ' . $sToDate);
        
        
        $iRow = 7;
        $oActiveSheet->mergeCells('A' . $iRow . ':I' . $iRow);
        $oActiveSheet->getStyle('A' . $iRow . ':I' . $iRow)->applyFromArray(array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRow, $infoStatement['card_partner_name']);
        
        $iRow = 8;
        $oActiveSheet->mergeCells('A' . $iRow . ':I' . $iRow);
        $oActiveSheet->getStyle('A' . $iRow . ':I' . $iRow)->applyFromArray(array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRow, $infoStatement['address'] . ' - MST:' . $infoStatement['tax_code']);
        
        
        $iRowTableHeader = 10;
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':L' . $iRowTableHeader)->applyFromArray([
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
        $oActiveSheet->setCellValue('I' . $iRowTableHeader, 'Mã lái xe');
        
        $oActiveSheet->setCellValue('J' . $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('K' . $iRowTableHeader, 'Số giao dịch');
        $oActiveSheet->setCellValue('L' . $iRowTableHeader, 'Biển số xe');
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
                    $sDataM = $aRequest['address_start'];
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
            $oActiveSheet->getCell('I' . $iOffset)->setValueExplicit($item['driver_code'], DataType::TYPE_STRING);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J' . $iOffset, $item['paid_amount']);
            
            $oActiveSheet->setCellValue('K' . $iOffset, $item['id']);
            $oActiveSheet->setCellValue('L' . $iOffset, $item['taxi_serial']);
            $oActiveSheet->setCellValue('N' . $iOffset, $sDataM);
            $oActiveSheet->setCellValue('L' . $iOffset, $sDataN);
            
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
        
        $aStyleTotal = array(
            'font' => [
                'bold'  => true,
                'size' => 12
            ]
        );
        
        $iRowTotal = $iOffset + 2;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '1. Tổng cước phát sinh');
        $oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_total']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '2. Tổng tiền được chiết khấu');
        $oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_discount']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '3. Tổng cước chưa bao gồm VAT');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_before_tax']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '4. VAT');
        $oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_tax']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '5. Phí khác (nếu có)');
        $oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, 0);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '6. TỔNG SỐ TIỀN PHẢI THANH TOÁN');
        $oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_after_discount']);
        
        
        //--- Điều chỉnh
        $bShowAdjust = false;
        $sStatementDate = $infoStatement['statement_date'];
        if (!empty($sStatementDate)) {
            if ( strpos($sStatementDate, '2021-11') || strpos($sStatementDate, '2021-12') ) {
                $bShowAdjust = true;
            }
        }
        if ($bShowAdjust) {
            $aStyleAdjust = array(
                'font' => [
                    'bold'      => true,
                    'size'      => 12,
                    'color'     => ['argb' => Color::COLOR_RED],
                ]
            );
            
            $iData01 = $infoStatement['amount_total'];
            $iData02 = $infoStatement['adjust_amount_before_tax'];
            $iData03 = $infoStatement['adjust_amount_tax'];
            $iData04 = $infoStatement['adjust_amount_total'];
            $iData05 = $infoStatement['adjust_discount'];
            $iData06 = $infoStatement['adjust_payment_amount'];
            
            $iRowTotal = $iRowTotal + 1;
            $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleAdjust);
            $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
            $oActiveSheet->setCellValue('A' . $iRowTotal, 'Cước chưa bao gồm VAT');
            $oActiveSheet->setCellValue('D' . $iRowTotal, $iData02);
            //$oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            
            $iRowTotal = $iRowTotal + 1;
            $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleAdjust);
            $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
            $oActiveSheet->setCellValue('A' . $iRowTotal, 'VAT 7%');
            $oActiveSheet->setCellValue('D' . $iRowTotal, $iData03);
            //$oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
            
            $iRowTotal = $iRowTotal + 1;
            $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleAdjust);
            $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
            $oActiveSheet->setCellValue('A' . $iRowTotal, 'Cước Taxi (VAT 7%)');
            $oActiveSheet->setCellValue('D' . $iRowTotal, $iData04);
            //$oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_00);
            
            $iRowTotal = $iRowTotal + 1;
            $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleAdjust);
            $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
            $oActiveSheet->setCellValue('A' . $iRowTotal, 'Số tiền CK');
            $oActiveSheet->setCellValue('D' . $iRowTotal, $iData05);
            //$oActiveSheet->getStyle('D'. $iRowTotal)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_CURRENCY_USD_SIMPLE);
            
            $iRowTotal = $iRowTotal + 1;
            $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleAdjust);
            $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
            $oActiveSheet->setCellValue('A' . $iRowTotal, 'Tổng số tiền thanh toán');
            $oActiveSheet->setCellValue('D' . $iRowTotal, $iData06);
        }
        
        //echo $_SERVER['DOCUMENT_ROOT']; exit();
        
        $oDateTime = new \DateTime($infoStatement['statement_date']);
        $sFilename = 'ky-sao-ke-'. $infoStatement['contract_code_postpaid'] ."-". $oDateTime->format('m-Y') .".xlsx";
        
        if ( $infoStatement['status'] == 1 ) {
            $sDestination = $_SERVER['DOCUMENT_ROOT'];
            $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'files';
            $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'sao-ke';
            $sDestination = $sDestination . DIRECTORY_SEPARATOR . (int)$oDateTime->format('y');
            $sDestination = $sDestination . DIRECTORY_SEPARATOR . (int)$oDateTime->format('m');
            if ( !is_dir($sDestination) ) {
                mkdir($sDestination, 0777, true);
            }
            
            $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
            $oWriter->save($sDestination . DIRECTORY_SEPARATOR . $sFilename);
        }
        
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
