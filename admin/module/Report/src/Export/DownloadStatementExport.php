<?php
namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

use function json_decode;

class DownloadStatementExport
{
    public function saveFile($aData, $infoStatement, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionProvinceCode     = $aOption['optionProvinceCode'];
        
        
        $oSpreadsheet = new Spreadsheet();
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
        $oActiveSheet->setCellValue('A2', '64 Hai Bà Trưng, Phường Bến Nghé, Quận 1, Tp.HCM');
        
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
        } 
        else {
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
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_total']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '2. Tổng tiền được chiết khấu');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_discount']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '3. Tổng cước chưa bao gồm VAT');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_before_tax']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '4. VAT');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_tax']);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '5. Phí khác (nếu có)');
        $oActiveSheet->setCellValue('D' . $iRowTotal, 0);
        
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '6. TỔNG SỐ TIỀN PHẢI THANH TOÁN');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $infoStatement['amount_after_discount']);
        
        
        $iRowSignature = $iRowTotal + 4;
        $oActiveSheet->getStyle('A' . $iRowSignature . ':I' . $iRowSignature)->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('B' . $iRowSignature, 'Nhân viên quản lý');
        $oActiveSheet->setCellValue('E' . $iRowSignature, 'Xác nhận của khách hàng');
        $oActiveSheet->setCellValue('I' . $iRowSignature, 'Thủ trưởng đơn vị');
        
        $sFilename = $infoStatement['contract_code'] ."_". $infoStatement['contract_code_cms'] ."_". $infoStatement['card_partner_name'] .".xlsx";
        
        $oDateTime = new \DateTime($infoStatement['statement_date']);
        $sDestination = $_SERVER['DOCUMENT_ROOT'];
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'data-file';
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'sao-ke';
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . (int)$oDateTime->format('Y');
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . (int)$oDateTime->format('m');
        
        $sFolderAgency = $oDateTime->format('Ymd');
        
        if ( !empty($infoStatement['agency_created_at']) ) {
            $oDateTime = new \Datetime($infoStatement['agency_created_at']);
            $iAgencyCreatedAt = $oDateTime->getTimestamp();
            $sFolderAgency = $sFolderAgency . $infoStatement['agency_followup'] . $iAgencyCreatedAt;
            
            $sDestination = $sDestination . DIRECTORY_SEPARATOR . $sFolderAgency;
        }
        
        //- tạo thư mục nếu chưa có
        if ( !is_dir($sDestination) ) {
            mkdir($sDestination, 0777, true);
        }
        
        // Xóa file đã tồn tại
        if ( file_exists($sDestination . DIRECTORY_SEPARATOR . $sFilename) ) {
            @unlink($sDestination . DIRECTORY_SEPARATOR . $sFilename);
        }
        
        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save($sDestination . DIRECTORY_SEPARATOR . $sFilename);
    }
}

