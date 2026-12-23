<?php

namespace CardPartner\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;


class CPCommonExport
{
    public function export($aData, $aOption)
    {
        ini_set('memory_limit', '256M');
        
        $aFilter                = $aOption['filter'];
        $optionProvince         = $aOption['optionProvince'];
        $optionStatus           = $aOption['optionStatus'];
        $optionPartnerType      = $aOption['optionPartnerType'];
        $optionPartnerGroup     = $aOption['optionPartnerGroup'];
        $infoAccount            = $aOption['infoAccount'];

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

        $oActiveSheet->getStyle('A1:O1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);
        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Đơn vị');
        $oActiveSheet->setCellValue('C1', 'Mã khách hàng');
        $oActiveSheet->setCellValue('D1', 'Tên khách hàng');
        $oActiveSheet->setCellValue('E1', 'Loại khách hàng');
        $oActiveSheet->setCellValue('F1', 'MST/CMND');
        $oActiveSheet->setCellValue('G1', 'Điện thoại');
        $oActiveSheet->setCellValue('H1', 'Thẻ trả sau');
        $oActiveSheet->setCellValue('I1', 'Thẻ trả trước');
        $oActiveSheet->setCellValue('J1', 'Tiền ký quỹ');
        $oActiveSheet->setCellValue('K1', 'Công nợ');
        $oActiveSheet->setCellValue('L1', 'Hạn mức');
        $oActiveSheet->setCellValue('M1', 'Trạng thái');
        $oActiveSheet->setCellValue('N1', 'Nhập liệu');
        $oActiveSheet->setCellValue('O1', 'Ngày tạo');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['customer_code']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['name']);


            $sData = '';
            if (isset($optionPartnerType[$item->partner_type])) {
                $sData =  $optionPartnerType[$item->partner_type];
            }
            if (isset($optionPartnerGroup[$item->vip_type])) {
                $sData = $sData . ' - ' . $optionPartnerGroup[$item->vip_type];
            }
            $oActiveSheet->setCellValue('E' . $iOffset, $sData);

            $sData = '';
            if ($item['partner_type'] == 1) $sData = $item['partner_cmt'];
            else $sData = $item['tax_code'];
            $oActiveSheet->getCell('F' . $iOffset)->setValueExplicit($sData, DataType::TYPE_STRING);

            $oActiveSheet->getCell('G' . $iOffset)->setValueExplicit($item['tel'], DataType::TYPE_STRING);

            $oActiveSheet->setCellValue('H' . $iOffset, $item['num_card_postpaid']);
            $oActiveSheet->setCellValue('I' . $iOffset, $item['num_card_prepaid']);
            
            $oActiveSheet->getStyle('J'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('J' . $iOffset, $item['balance']);
            
            $oActiveSheet->getStyle('K'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('K' . $iOffset, $item['partner_debt']);
            
            $oActiveSheet->getStyle('L'.$iOffset)->getNumberFormat()->setFormatCode('#,##0');
            $oActiveSheet->setCellValue('L' . $iOffset, $item['partner_limit']);

            $sData = '';
            if (isset($optionStatus[$item->status])) {
                $sData =  $optionStatus[$item->status];
            }
            $oActiveSheet->setCellValue('M' . $iOffset, $sData);

            if ($item->import_id > 0) {
                $oActiveSheet->setCellValue('N' . $iOffset, 'File');
            } else {
                $oActiveSheet->setCellValue('N' . $iOffset, 'Manual');
            }

            $oActiveSheet->setCellValue('O' . $iOffset, $item['create_date']);
        }

        $oSpreadsheet->setActiveSheetIndex(0);

        $sFilename = 'danh-sach-khach-hang.xlsx';

        $sDestination = $_SERVER['DOCUMENT_ROOT'];
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'file';
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'DSKH01';
        if ( is_dir($sDestination) ) {
            @rmdir($sDestination);
        }
        
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . date('YmdH');
        if (!is_dir($sDestination)) {
            mkdir($sDestination, 0777, true);
        }

        $oWriter = IOFactory::createWriter($oSpreadsheet, 'Xlsx');
        $oWriter->save($sDestination . DIRECTORY_SEPARATOR . $sFilename);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'. $sFilename .'"');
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
