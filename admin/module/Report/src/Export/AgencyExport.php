<?php

namespace Report\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class AgencyExport
{
    public function export($aData, $aOption)
    {
        $aFilter                = $aOption['filter'];
        $optionRole             = $aOption['optionRole'];
        $optionStatus           = $aOption['optionStatus'];

        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->getProperties()->setCreator('ECard')
            ->setLastModifiedBy('ECard')
            ->setTitle('Báo cáo quản trị cấp quyền User đăng nhập');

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


        $oActiveSheet->getStyle('A1:L1')->applyFromArray([
            'font' => [
                'bold' => true
            ]
        ]);

        $oActiveSheet->setCellValue('A1', 'STT');
        $oActiveSheet->setCellValue('B1', 'Mã ĐV');
        $oActiveSheet->setCellValue('C1', 'Tên đơn vị');
        $oActiveSheet->setCellValue('D1', 'Phân quyền');
        $oActiveSheet->setCellValue('E1', 'Mã NV');
        $oActiveSheet->setCellValue('F1', 'Họ và tên');
        $oActiveSheet->setCellValue('G1', 'Tên đăng nhập');
        $oActiveSheet->setCellValue('H1', 'Tình trạng');
        $oActiveSheet->setCellValue('I1', 'Email');
        $oActiveSheet->setCellValue('J1', 'Điện thoại');
        $oActiveSheet->setCellValue('K1', 'Người tạo');
        $oActiveSheet->setCellValue('L1', 'Thời điểm tạo');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $oActiveSheet->setCellValue('A' . $iOffset, $stt);
            $oActiveSheet->setCellValue('B' . $iOffset, $item['province_code']);
            $oActiveSheet->setCellValue('C' . $iOffset, $item['province_name']);
            $oActiveSheet->setCellValue('D' . $iOffset, $item['role_name']);
            $oActiveSheet->setCellValue('E' . $iOffset, $item['id']);
            $oActiveSheet->setCellValue('F' . $iOffset, $item['fullname']);
            $oActiveSheet->setCellValue('G' . $iOffset, $item['username']);
            $oActiveSheet->setCellValue('H' . $iOffset, $optionStatus[$item['status']]);
            $oActiveSheet->setCellValue('I' . $iOffset, $item['email']);
            
            $oActiveSheet->getCell('J' . $iOffset)->setValueExplicit($item['phone'], DataType::TYPE_STRING);
            
            $oActiveSheet->setCellValue('K' . $iOffset, $item['creator_fullname']);
            $oActiveSheet->setCellValue('L' . $iOffset, $item['create_date']);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="bao-cao-quan-tri-cap-quyen-dang-nhap.xlsx"');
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
}