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

class CardPartnerExport
{
    public function export($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionStatus           = $aOption['optionStatus'];

        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Báo cáo tổng dư nợ');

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



        $oActiveSheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);

        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã ĐV');
        $oActiveSheet->setCellValue('C1', 'Tên ĐVQLKH');
        $oActiveSheet->setCellValue('D1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('E1', 'Số hợp đồng');
        $oActiveSheet->setCellValue('F1', 'Khách hàng');
        $oActiveSheet->setCellValue('G1', 'Tổng hạn mức được cấp');
        $oActiveSheet->setCellValue('H1', 'Tổng dư nợ chưa thanh toán');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['contract_code_postpaid']);
            $oActiveSheet->setCellValue('F' . $iOffset, $item['name']);
            $oActiveSheet->setCellValue('G' . $iOffset, $item['partner_limit']);
            $oActiveSheet->setCellValue('H' . $iOffset, $item['partner_debt']);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bao-cao-tong-du-no.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');

        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0

        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }

    public function total($aData, $aOption)
    {

        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];

        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Doanh thu khách hàng');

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

        /*
        $oActiveSheet->mergeCells('A2:H2');
        $oActiveSheet->getStyle('A2:H2')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 15
            ]
        ]);
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO TỔNG HỢP DƯ NỢ SAO KÊ TRONG KỲ (R02)');
        */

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
        $oActiveSheet->mergeCells('A2:H2');
        $oActiveSheet->getStyle('A2:H2')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 13
            ]
        ]);
        $oActiveSheet->setCellValue('A2', 'Từ ngày: ' . $sFromDateTime . '. Đến ngày: ' . $sToDateTime);


        $iRowTableHeader = 4;
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':H' . $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ],
            /*
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_THIN],
                'right' => ['borderStyle' => Border::BORDER_THIN],
            ],
            */
        ]);
        $oActiveSheet->setCellValue('A' . $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B' . $iRowTableHeader, 'Mã ĐV quản lý KH');
        $oActiveSheet->setCellValue('C' . $iRowTableHeader, 'Tên ĐV quản lý KH');
        $oActiveSheet->setCellValue('D' . $iRowTableHeader, 'Khách hàng');
        $oActiveSheet->setCellValue('E' . $iRowTableHeader, 'Mã khách hàng');
        $oActiveSheet->setCellValue('F' . $iRowTableHeader, 'Phát sinh trong kỳ');
        $oActiveSheet->setCellValue('G' . $iRowTableHeader, 'Trả sau');
        $oActiveSheet->setCellValue('H' . $iRowTableHeader, 'Trả trước');


        $iOffset = 5;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->getCell('B'.$iOffset)->setValueExplicit($item['province_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('C'.$iOffset)->setValueExplicit($item['province_name'], DataType::TYPE_STRING);

            $oActiveSheet->setCellValue('D' . $iOffset, $item['customer_name']);
            $oActiveSheet->getCell('E'.$iOffset)->setValueExplicit($item['customer_code'], DataType::TYPE_STRING);

            $iData = $item['no_tra_sau'] + $item['no_tra_truoc'];
            $oActiveSheet->getStyle('F'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('F' . $iOffset, $iData);

            $oActiveSheet->getStyle('G'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('G' . $iOffset, $item['no_tra_sau']);
            
            $oActiveSheet->getStyle('H'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('H' . $iOffset, $item['no_tra_truoc']);

            $iOffset++;
        }

        /*
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=total-customer.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter = new Csv($oSpreadsheet);
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        */


        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="doanh-thu-khach-hang.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');

        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0

        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }

    public function totalHo($aData, $aOption)
    {

        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];
        // $optionStatus = $aOption['optionStatus'];

        $oSpreadsheet = new Spreadsheet();
        $oCsvWriter = new Csv($oSpreadsheet);

        $oSpreadsheet->setActiveSheetIndex(0);
        $oActiveSheet = $oSpreadsheet->getActiveSheet();

        //$oSpreadsheet->getActiveSheet()->getColumnDimension('A')->setAutoSize($pValue)

        $oActiveSheet->getColumnDimension('A')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('B')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('C')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('D')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('E')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('F')->setAutoSize(true);
        $oActiveSheet->getColumnDimension('G')->setAutoSize(true);

        $oActiveSheet->mergeCells('A2:F2');
        $oActiveSheet->getStyle('A2:F2')->applyFromArray(array(
            'font' => array(
                'bold'  => true,
            ),
        ));
        $oActiveSheet->setCellValue('A2', 'Từ ngày: ' . $aFilter['from-date'] . '. Đến ngày: ' . $aFilter['to-date']);

        $iRowTableHeader = 4;
        $oActiveSheet->setCellValue('A' . $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B' . $iRowTableHeader, 'Đơn vị');
        $oActiveSheet->setCellValue('C' . $iRowTableHeader, 'Khách hàng');
        $oActiveSheet->setCellValue('D' . $iRowTableHeader, 'Mã khách hàng');
        $oActiveSheet->setCellValue('E' . $iRowTableHeader, 'Phát sinh trong kỳ');
        $oActiveSheet->setCellValue('F' . $iRowTableHeader, 'Trả sau');
        $oActiveSheet->setCellValue('G' . $iRowTableHeader, 'Trả trước');


        $iOffset = 5;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);

            $sData = '';
            if ($optionProvince[$item['province_id']]) {
                $sData = $optionProvince[$item['province_id']];
            }
            $oActiveSheet->setCellValue('B' . $iOffset, $sData);

            $oActiveSheet->setCellValue('C' . $iOffset, $item['customer_name']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['customer_code']);

            $iData = $item['no_tra_sau'] + $item['no_tra_truoc'];
            $oActiveSheet->setCellValue('E' . $iOffset, $iData);

            $oActiveSheet->setCellValue('F' . $iOffset, $item['no_tra_sau']);
            $oActiveSheet->setCellValue('G' . $iOffset, $item['no_tra_truoc']);

            $iOffset++;
        }

        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=total-customer.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
    }

    public function statement($aData, $aOption)
    {
        $aFilter            = $aOption['filter'];
        $optionDiscount     = $aOption['optionDiscount'];
        
        $bolShowAdjust = false;
        if (str_contains($aFilter['date_range'], '::2021-11') || str_contains($aFilter['date_range'], '::2021-12')) {
            $bolShowAdjust = true;
        }

        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BCTH dư nợ sao kê (R02)');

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

        $oActiveSheet->mergeCells('A2:I2');
        $oActiveSheet->getStyle('A2:I2')->applyFromArray([
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO TỔNG HỢP DƯ NỢ SAO KÊ TRONG KỲ (R02)');


        $iRowDate = 4;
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
        $oActiveSheet->mergeCells('A' . $iRowDate . ':I' . $iRowDate);
        $oActiveSheet->getStyle('A' . $iRowDate . ':I' . $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowDate, 'Từ ngày: ' . $sFromDate . '. Đến ngày: ' . $sToDate);


        $iRowTableHeader = 6;
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':R' . $iRowTableHeader)->applyFromArray([
            'borders' => [
                'allborders' => [
                    'style' => Border::BORDER_THIN
                ]
            ],
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A' . $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B' . $iRowTableHeader, 'Mã khách hàng');
        $oActiveSheet->setCellValue('C' . $iRowTableHeader, 'Mã KH Oracle');
        $oActiveSheet->setCellValue('D' . $iRowTableHeader, 'Mã KH CMS');
        $oActiveSheet->setCellValue('E' . $iRowTableHeader, 'Số hợp đồng');
        $oActiveSheet->setCellValue('F' . $iRowTableHeader, 'Số HĐ CMS');
        $oActiveSheet->setCellValue('G' . $iRowTableHeader, 'Số HĐ taxi card');
        $oActiveSheet->setCellValue('H' . $iRowTableHeader, 'Chính sách chiết khấu');
        $oActiveSheet->setCellValue('I' . $iRowTableHeader, 'Khách hàng');
        $oActiveSheet->setCellValue('J' . $iRowTableHeader, 'Mã số thuế');
        $oActiveSheet->setCellValue('K' . $iRowTableHeader, 'NV quản lý');
        $oActiveSheet->setCellValue('L' . $iRowTableHeader, 'Mã ĐV quản lý KH');
        $oActiveSheet->setCellValue('M' . $iRowTableHeader, 'Tên ĐV quản lý KH');
        $oActiveSheet->setCellValue('N' . $iRowTableHeader, 'Dư nợ phát sinh trong kỳ');
        $oActiveSheet->setCellValue('O' . $iRowTableHeader, 'Chiết khấu');
        $oActiveSheet->setCellValue('P' . $iRowTableHeader, 'Dư nợ phát sinh trong kỳ chưa VAT');
        $oActiveSheet->setCellValue('Q' . $iRowTableHeader, 'VAT');
        $oActiveSheet->setCellValue('R' . $iRowTableHeader, 'Tổng dư nợ trong kỳ');
        

        if ($bolShowAdjust) {
            $oActiveSheet->setCellValue('S' . $iRowTableHeader, 'Cước chưa bao gồm VAT');
            $oActiveSheet->setCellValue('T' . $iRowTableHeader, 'VAT 7%');
            $oActiveSheet->setCellValue('U' . $iRowTableHeader, 'Cước Taxi (VAT 7%)');
            $oActiveSheet->setCellValue('V' . $iRowTableHeader, 'Số tiền CK');
            $oActiveSheet->setCellValue('W' . $iRowTableHeader, 'Tổng số tiền thanh toán');
        }


        $iOffset = 7;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->getCell('B'.$iOffset)->setValueExplicit($item['customer_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('C'.$iOffset)->setValueExplicit($item['orc_code'], DataType::TYPE_STRING);
            
            $oActiveSheet->getCell('D'.$iOffset)->setValueExplicit($item['cms_customer_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('E'.$iOffset)->setValueExplicit($item['contract_code_postpaid'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('F'.$iOffset)->setValueExplicit($item['contract_code_cms'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('G'.$iOffset)->setValueExplicit($item['contract_code_taxi_card'], DataType::TYPE_STRING);
            
            $sData = '';
            if ( isset($optionDiscount[$item['discount_id']]) ) {
                $sData = $optionDiscount[$item['discount_id']];
            }
            $oActiveSheet->getCell('H'.$iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);
            
            $oActiveSheet->getCell('I'.$iOffset)->setValueExplicit($item['customer_name'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('J'.$iOffset)->setValueExplicit($item['tax_code'], DataType::TYPE_STRING);
            $oActiveSheet->setCellValue('K' . $iOffset, $item['fullname']);

            $oActiveSheet->setCellValue('L' . $iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('M' . $iOffset, $item['province_name']);
            
            $oActiveSheet->getStyle('N'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('N' . $iOffset, $item['amount_total']);
            
            $oActiveSheet->getStyle('O'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('O' . $iOffset, $item['amount_discount']);
            
            $oActiveSheet->getStyle('P'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('P' . $iOffset, $item['amount_before_tax']);
            
            $oActiveSheet->getStyle('Q'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('Q' . $iOffset, $item['amount_tax']);
            
            $oActiveSheet->getStyle('R'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('R' . $iOffset, $item['amount_after_discount']);

            if ($bolShowAdjust) {
                $iData01 = $item['amount_total'];
                $iData02 = $item['adjust_amount_before_tax'];
                $iData03 = $item['adjust_amount_tax'];
                $iData04 = $item['adjust_amount_total'];
                $iData05 = $item['adjust_discount'];
                $iData06 = $item['adjust_payment_amount'];

                $oActiveSheet->getStyle('S'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('S' . $iOffset, $iData02);

                $oActiveSheet->getStyle('T'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('T' . $iOffset, $iData03);
                
                $oActiveSheet->getStyle('U'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('U' . $iOffset, $iData04);
                
                $oActiveSheet->getStyle('V'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('V' . $iOffset, $iData05);
                
                $oActiveSheet->getStyle('W'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('W' . $iOffset, $iData06);
            }

            $iOffset++;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="R02-bcth-du-no-sao-ke.xlsx"');
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');

        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0

        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save('php://output');
        exit;
    }

    public function exportDetailStatement($aData, $infoStatement, $aOption)
    {
        $aFilter            = $aOption['filter'];
        $optionProvince     = $aOption['optionProvince'];
        $optionProvinceCode = $aOption['optionProvinceCode'];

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
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':M' . $iRowTableHeader)->applyFromArray([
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


        //--- Điều chỉnh
        $bShowAdjust = false;
        $sStatementDate = $infoStatement['statement_date'];
        if (!empty($sStatementDate)) {
            if (str_contains($sStatementDate, '2021-11') || str_contains($sStatementDate, '2021-12')) {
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

        $iRowSignature = $iRowTotal + 4;
        $oActiveSheet->getStyle('A' . $iRowSignature . ':I' . $iRowSignature)->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('B' . $iRowSignature, 'Nhân viên quản lý');
        $oActiveSheet->setCellValue('E' . $iRowSignature, 'Xác nhận của khách hàng');
        $oActiveSheet->setCellValue('I' . $iRowSignature, 'Thủ trưởng đơn vị');
        
        $sFilename = $infoStatement['contract_code'] ."_". $infoStatement['contract_code_cms'] ."_". $infoStatement['card_partner_name'] .".xlsx";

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
    
    public function exportDetailStatementV2($aData, $infoStatement, $aOption)
    {
        $oStatementDate = new \DateTime($infoStatement['statement_date']);
        $iYear      = (int)$oStatementDate->format('Y');
        $iMonth     = (int)$oStatementDate->format('m');
        if ( $iYear == 2022 || $iYear == 2024 ) {
            $iVAT = 1.08;
        }
        else {
            if ( $iYear == 2023 ) {
                if ( $iMonth > 6 ) {
                    $iVAT = 1.08;
                }
                else {
                    $iVAT = 1.1;
                }
            }
            elseif ( $iYear == 2025 ) {
                $iVAT = 1.08;
            }
            elseif ( $iYear == 2026 ) {
                $iVAT = 1.08;
            }
            else {
                $iVAT = 1.1;
            }
        }
        
        
        $aFilter            = $aOption['filter'];
        $optionProvince     = $aOption['optionProvince'];
        $optionProvinceCode = $aOption['optionProvinceCode'];
        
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
        
        $aStyleTotal = array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        );
        $oActiveSheet->mergeCells('A1:D1');
        $oActiveSheet->getStyle('A1:D1')->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('A1', $infoStatement['bu_name']);
        
        $oActiveSheet->mergeCells('A2:D2');
        $oActiveSheet->getStyle('A2:D2')->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('A2', $infoStatement['bu_address']);
        
        $oActiveSheet->mergeCells('A3:D3');
        $oActiveSheet->getStyle('A3:D3')->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('A3', 'MST:'. $infoStatement['bu_tax_code']);
        
        
        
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
        $oActiveSheet->getStyle('A' . $iRowTableHeader . ':M' . $iRowTableHeader)->applyFromArray([
            'font' => [
                'bold'  => true,
            ]
        ]);
        $oActiveSheet->setCellValue('A' . $iRowTableHeader, 'STT');
        $oActiveSheet->setCellValue('B' . $iRowTableHeader, 'Tên in trên thẻ');
        $oActiveSheet->setCellValue('C' . $iRowTableHeader, 'Số thẻ');
        $oActiveSheet->setCellValue('D' . $iRowTableHeader, 'Ngày giao dịch');
        $oActiveSheet->setCellValue('E' . $iRowTableHeader, 'Số giao dịch');
        $oActiveSheet->setCellValue('F' . $iRowTableHeader, 'Số tài');
        $oActiveSheet->setCellValue('G' . $iRowTableHeader, 'Mã lái xe');
        $oActiveSheet->setCellValue('H' . $iRowTableHeader, 'Số tiền');
        $oActiveSheet->setCellValue('I' . $iRowTableHeader, 'Tổng số tiền');
        $oActiveSheet->setCellValue('J' . $iRowTableHeader, 'Số tiền phát sinh trong kỳ chưa VAT');
     
        $oActiveSheet->setCellValue('K' . $iRowTableHeader, 'Biển số xe');
        $oActiveSheet->setCellValue('L' . $iRowTableHeader, 'Điểm đi');
        $oActiveSheet->setCellValue('M' . $iRowTableHeader, 'Điểm đến');
        $oActiveSheet->setCellValue('N' . $iRowTableHeader, 'Đơn vị phát sinh');
        
        $iCardId = 0;
        $iTotalAmountCard = 0;
        $iTotalAmount = 0;
        $iTotalSheetColumnJ         = 0;
        $iOffsetAdjustColumnJ01     = 0;
        $iOffsetAdjustColumnJ02     = 0;
        $iOffsetAdjustColumnJ03     = 0;
        $iDataAdjustColumnJ01       = 0;
        $iDataAdjustColumnJ02       = 0;
        $iDataAdjustColumnJ03       = 0;
        $iTotalSheetColumnK         = 0;
        $iOffset = 11;
        $stt = 0;
        $iDataAdjust01 = 0;
        foreach ($aData as $item) {
            if ($iOffset == 11) $iCardId = $item['card_id'];
            if ($iCardId != $item['card_id']) {
                $oActiveSheet->getStyle('I' . $iOffset)->getFont()->setBold(true);
                $oActiveSheet->getStyle('I' . $iOffset)->getNumberFormat()->setFormatCode('#,##0');
                $oActiveSheet->setCellValue('I' . $iOffset, $iTotalAmountCard);
                $iTotalAmountCard = 0;
                $iCardId = $item['card_id'];
                $iOffset++;
            }
            
            $sDataPickup = $sAddressStart = $sAddressEnd = '';
            if (!empty($item['request_info'])) {
                $aRequest = json_decode($item['request_info'], true);
                
                if (!empty($aRequest['time_pickup'])) {
                    $sDataPickup = $aRequest['time_pickup'];
                }
                
                if (!empty($aRequest['address_start'])) {
                    $sAddressStart = $aRequest['address_start'];
                }
                if (!empty($aRequest['address_end'])) {
                    $sAddressEnd = $aRequest['address_end'];
                }
            }
            
            $stt++;
            $iTotalAmountCard = $iTotalAmountCard + $item['paid_amount'];
            
            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['card_name']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['card_number']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['date_for_report']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['id']);
            
            $oActiveSheet->getCell('F' . $iOffset)->setValueExplicit($item['taxi_code'], DataType::TYPE_STRING);
            $oActiveSheet->getCell('G' . $iOffset)->setValueExplicit($item['driver_code'], DataType::TYPE_STRING);
            
            $oActiveSheet->getStyle('H'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('H' . $iOffset, $item['paid_amount']);
            
            $iData = round($item['paid_amount'] / $iVAT);
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J' . $iOffset, $iData);
            $iDataAdjustColumnJ01       = $iData;
            $iOffsetAdjustColumnJ01     = 'J' . $iOffset;
            $iTotalSheetColumnJ         = $iTotalSheetColumnJ + $iData;

            $oActiveSheet->setCellValue('K' . $iOffset, $item['taxi_serial']);
            $oActiveSheet->setCellValue('L' . $iOffset, $sAddressStart);
            $oActiveSheet->setCellValue('M' . $iOffset, $sAddressEnd);
            
            $sData = '';
            if (isset($optionProvinceCode[$item->driver_province_id])) {
                $sData = $optionProvinceCode[$item->driver_province_id];
            }
            if (isset($optionProvince[$item->driver_province_id])) {
                $sData = $sData . "-" . $optionProvince[$item->driver_province_id];
            }
            $oActiveSheet->setCellValue('N' . $iOffset, $sData);
            
            $iTotalAmount = $iTotalAmount + $item['paid_amount'];
            $iOffset++;
        }
        
        // Tổng của thẻ cuối cùng
        if ( $iTotalAmountCard > 0 ) {
            
            $oActiveSheet->getStyle('I'. $iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->getStyle('I'. $iOffset)->getFont()->setBold(true);
            $oActiveSheet->setCellValue('I'. $iOffset, $iTotalAmountCard);
        }
        
        $iOffset = $iOffset + 1;
        $iOffsetAdjustColumnJ02     = 'J' . $iOffset;
        $iDataAdjustColumnJ02       = 0;
        $oActiveSheet->setCellValue('B' . $iOffset, 'Chiết khấu thương mại');
        $oActiveSheet->getStyle($iOffsetAdjustColumnJ02)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue($iOffsetAdjustColumnJ02, $iDataAdjustColumnJ02);
        
        $iOffset = $iOffset + 1;
        $iOffsetAdjustColumnJ03     = 'J' . $iOffset;
        $iDataAdjustColumnJ03       = $iTotalSheetColumnJ;
        $oActiveSheet->getStyle($iOffsetAdjustColumnJ03)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->getStyle($iOffsetAdjustColumnJ03)->getFont()->setBold(true);
        $oActiveSheet->setCellValue($iOffsetAdjustColumnJ03, $iDataAdjustColumnJ03);
        
        
        
        $aStyleTotal = array(
            'font' => [
                'bold'  => true,
                'size' => 12
            ]
        );
        
        
        $iRowTitlePlus = $iOffset + 2;
        $oActiveSheet->getStyle('A' . $iRowTitlePlus . ':H' . $iRowTitlePlus)->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('E' . $iRowTitlePlus, 'Tách VAT');
        $oActiveSheet->setCellValue('F' . $iRowTitlePlus, 'Đối chiếu');
        $oActiveSheet->setCellValue('G' . $iRowTitlePlus, 'Lệch');
        $oActiveSheet->setCellValue('H' . $iRowTitlePlus, 'Sau khi ĐC lệch');
        
        
        //-- cập nhật dữ liệu
        $iResultStatementD01        = $infoStatement['amount_total'];
        $iResultStatementD02        = $infoStatement['amount_discount'];
        $iResultStatementD03        = $infoStatement['amount_before_tax'];
        $iResultStatementD04        = $infoStatement['amount_tax'];
        $iResultStatementD06        = $infoStatement['amount_after_discount'];
        
        $iTotalBeforeTaxPlus01      = round($iResultStatementD01 / $iVAT);
        $iTotalBeforeTaxPlus02      = round($iResultStatementD02 / $iVAT);
        $iTotalBeforeTaxPlus03      = $iTotalBeforeTaxPlus01 - $iTotalBeforeTaxPlus02;
        $iTotalBeforeTaxPlus04      = $iResultStatementD04;
        $iTotalBeforeTaxPlus06      = $iResultStatementD06;
        
        $iTotalCompareF01           = $iTotalSheetColumnJ;
        $iTotalCompareF02           = 0;
        $iTotalCompareF03           = 0;
        $iTotalCompareF04           = $iResultStatementD04;
        $iTotalCompareF06           = $iResultStatementD06;
        
        //-- Xử lý độ lệch
        $iTotalDifferenceG01        = $iTotalBeforeTaxPlus01 - $iTotalCompareF01;
        $iTotalDifferenceG03        = $iTotalBeforeTaxPlus03 - $iResultStatementD03;
        
        $iTotalCompareF01           = $iTotalCompareF01 + $iTotalDifferenceG01;
        $iTotalCompareF02           = $iTotalBeforeTaxPlus02 + $iTotalDifferenceG03;
        $iTotalCompareF03           = $iTotalCompareF01 - $iTotalCompareF02;
        
        
        $iDataAdjustColumnJ01 = $iDataAdjustColumnJ01 + $iTotalDifferenceG01;
        $oActiveSheet->setCellValue($iOffsetAdjustColumnJ01, $iDataAdjustColumnJ01);
        $oActiveSheet->setCellValue($iOffsetAdjustColumnJ02, 0 - $iTotalCompareF02);
        $iDataAdjustColumnJ03 = $iDataAdjustColumnJ03 + $iTotalDifferenceG01 - $iTotalCompareF02;
        $oActiveSheet->setCellValue($iOffsetAdjustColumnJ03, $iDataAdjustColumnJ03);
        
        
        //---- 1. Tổng cước phát sinh
        $iRowTotal = $iOffset + 3;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '1. Tổng cước phát sinh');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $iResultStatementD01);
        
        $oActiveSheet->getStyle('E' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('E' . $iRowTotal, $iTotalBeforeTaxPlus01);
        
        $oActiveSheet->getStyle('F' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('F' . $iRowTotal, $iTotalCompareF01);
        
        $oActiveSheet->getStyle('G' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('G' . $iRowTotal, $iTotalDifferenceG01);
        
        
        //---- 2. Tổng tiền chiết khấu trên tổng cước phát sinh
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '2. Tổng tiền được chiết khấu');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $iResultStatementD02);
        
        $oActiveSheet->getStyle('E' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('E' . $iRowTotal, $iTotalBeforeTaxPlus02);
        
        $oActiveSheet->getStyle('F' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('F' . $iRowTotal, $iTotalCompareF02);
        
        
        //----- 3. Tổng cước chưa bao gồm VAT
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '3. Tổng cước chưa bao gồm VAT');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $iResultStatementD03);
        
        $oActiveSheet->getStyle('E' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('E' . $iRowTotal, $iTotalBeforeTaxPlus03);
        
        $oActiveSheet->getStyle('F' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('F' . $iRowTotal, $iTotalCompareF03);
        
        $oActiveSheet->getStyle('G' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('G' . $iRowTotal, $iTotalDifferenceG03);
        
        //----- 4. VAT
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '4. VAT');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $iResultStatementD04);
        
        $oActiveSheet->getStyle('E' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('E' . $iRowTotal, $iTotalBeforeTaxPlus04);
        
        $oActiveSheet->getStyle('F' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('F' . $iRowTotal, $iTotalCompareF04);
        
        
        //----- 5. Phí khác (nếu có)
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '5. Phí khác (nếu có)');
        $oActiveSheet->setCellValue('D' . $iRowTotal, 0);
        $oActiveSheet->setCellValue('E' . $iRowTotal, 0);
        $oActiveSheet->setCellValue('F' . $iRowTotal, 0);
        
        
        //----- 6. TỔNG SỐ TIỀN PHẢI THANH TOÁN
        $iRowTotal = $iRowTotal + 1;
        $oActiveSheet->getStyle('A' . $iRowTotal . ':D' . $iRowTotal)->applyFromArray($aStyleTotal);
        $oActiveSheet->mergeCells('A' . $iRowTotal . ':C' . $iRowTotal);
        $oActiveSheet->setCellValue('A' . $iRowTotal, '6. TỔNG SỐ TIỀN PHẢI THANH TOÁN');
        $oActiveSheet->getStyle('D' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('D' . $iRowTotal, $iResultStatementD06); 
        
        $oActiveSheet->getStyle('E' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('E' . $iRowTotal, $iTotalBeforeTaxPlus06);
        
        $oActiveSheet->getStyle('F' . $iRowTotal)->getNumberFormat()->setFormatCode('#,##0');
        $oActiveSheet->setCellValue('F' . $iRowTotal, $iTotalCompareF06);
        
        
                
        $iRowSignature = $iRowTotal + 4;
        $oActiveSheet->getStyle('A' . $iRowSignature . ':I' . $iRowSignature)->applyFromArray($aStyleTotal);
        $oActiveSheet->setCellValue('B' . $iRowSignature, 'Nhân viên quản lý');
        $oActiveSheet->setCellValue('E' . $iRowSignature, 'Xác nhận của khách hàng');
        $oActiveSheet->setCellValue('I' . $iRowSignature, 'Thủ trưởng đơn vị');
        
        $sFilename = $infoStatement['contract_code'] ."_". $infoStatement['contract_code_cms'] ."_". $infoStatement['card_partner_name'] .".xlsx";
        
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