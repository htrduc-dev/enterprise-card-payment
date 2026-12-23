<?php

namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class CPContractExport
{
    public function export($aData, $aOption)
    {
        $aFilter = $aOption['filter'];
        $optionProvince = $aOption['optionProvince'];

        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('BÁO CÁO TỔNG HỢP KHÁCH HÀNG SỬ DỤNG THẺ TRẢ SAU');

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

        $oActiveSheet->mergeCells('A2:I2');
        $oActiveSheet->getStyle('A2:I2')->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 14
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A2', 'BÁO CÁO TỔNG HỢP KHÁCH HÀNG SỬ DỤNG THẺ TRẢ SAU');
        
        /*
        $iRowDate = 4;
        $oActiveSheet->mergeCells('A' . $iRowDate . ':I' . $iRowDate);
        $oActiveSheet->getStyle('A' . $iRowDate . ':I' . $iRowDate)->applyFromArray(array(
            'font' => [
                'bold'  => true,
                'size' => 11
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('A' . $iRowDate, 'Từ ngày: ' . $sFromDate . '. Đến ngày: ' . $sToDate);
        */
        
        
        $iRowTableHeader1 = 5;
        $iRowTableHeader2 = 6;

        $oActiveSheet->mergeCells('A4:A5');
        $oActiveSheet->setCellValue('A4', 'STT');
        
        $oActiveSheet->mergeCells('B4:B5');
        $oActiveSheet->setCellValue('B4', 'Mã đơn vị');
        
        $oActiveSheet->mergeCells('C4:C5');
        $oActiveSheet->setCellValue('C4', 'Tên đơn vị');
        
        $oActiveSheet->mergeCells('D4:F4');
        $oActiveSheet->getStyle('D4:F4')->applyFromArray(array(           
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('D4', 'ĐƯỢC PHÁT HÀNH');
        
        $oActiveSheet->mergeCells('G4:H4');
        $oActiveSheet->getStyle('G4:H4')->applyFromArray(array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('G4', 'KHÔNG PHÁT SINH GD');
        
        $oActiveSheet->mergeCells('I4:K4');
        $oActiveSheet->getStyle('I4:K4')->applyFromArray(array(
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ));
        $oActiveSheet->setCellValue('I4', 'THANH LÝ');
        
        $oActiveSheet->setCellValue('D5', 'Số lượng hợp đồng');
        $oActiveSheet->setCellValue('E5', 'Số lượng thẻ');
        $oActiveSheet->setCellValue('F5', 'Tổng tiền ký quỹ');
        $oActiveSheet->setCellValue('G5', 'Số lượng hợp đồng');
        $oActiveSheet->setCellValue('H5', 'Số lượng thẻ');
        $oActiveSheet->setCellValue('I5', 'Số lượng hợp đồng');
        $oActiveSheet->setCellValue('J5', 'Số lượng thẻ');
        $oActiveSheet->setCellValue('K5', 'Tổng tiền ký quỹ');


        $iOffset = 6;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['total_contract']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['total_card']);
            $oActiveSheet->setCellValue('F' . $iOffset, $item['total_balance']);
            
            $oActiveSheet->setCellValue('G' . $iOffset, $item['total_contract_unused']);
            $oActiveSheet->setCellValue('H' . $iOffset, $item['total_card_unused']);
            
            $oActiveSheet->setCellValue('I' . $iOffset, $item['total_contract_liquidated']);
            $oActiveSheet->setCellValue('J' . $iOffset, $item['total_card_liquidated']);
            $oActiveSheet->setCellValue('K' . $iOffset, $item['total_balance_liquidated']);
            
            $iOffset++;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bao-cao-tong-hop-khach-hang-su-dung-the-tra-sau.xlsx"');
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