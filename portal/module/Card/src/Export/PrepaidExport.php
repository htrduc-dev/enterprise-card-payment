<?php

namespace Card\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
//use PhpOffice\PhpSpreadsheet\Writer\Csv;

class PrepaidExport
{
    public function export($aData, $aOption)
    {
        $aFilter = $aOption['filter'];
        $oSpreadsheet = new Spreadsheet();
        $oSpreadsheet->setActiveSheetIndex(0);
        $activeSheet = $oSpreadsheet->getActiveSheet();

        $activeSheet->setCellValue('A1', 'STT');
        $activeSheet->setCellValue('B1', 'Thẻ');
        $activeSheet->setCellValue('C1', 'SĐT chủ thẻ');
        $activeSheet->setCellValue('D1', 'Tên in trên thẻ');
        $activeSheet->setCellValue('E1', 'Số dư');
        $activeSheet->setCellValue('F1', 'Ngày phát hành');
        $activeSheet->setCellValue('G1', 'Ngày hết hạn');
        $activeSheet->setCellValue('H1', 'Trạng thá');

        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $iOffset++;
            $stt++;

            $activeSheet->setCellValue('A' . $iOffset, $stt);
            $activeSheet->setCellValue('B' . $iOffset, $item['card_number']);
            $activeSheet->setCellValue('C' . $iOffset, $item['mobile']);
            $activeSheet->setCellValue('D' . $iOffset, $item['card_name']);
            $activeSheet->setCellValue('E' . $iOffset, $item['balance']);
            $activeSheet->setCellValue('F' . $iOffset, $item['issued_date']);
            $activeSheet->setCellValue('G' . $iOffset, $item['expiry_date']);


            if ($item->unblock_status == 1) {
                $activeSheet->setCellValue('H' . $iOffset, 'Đang mở');
            } else {
                $activeSheet->setCellValue('H' . $iOffset, 'Đang khóa');
            }
        }

        /*
        $oCsvWriter = new Csv($oSpreadsheet);
        header('Content-Encoding: UTF-8');
        header("Content-type:text/csv;charset=UTF-8");
        header('Content-Disposition: attachment;filename=the-tra-truoc.csv');
        header('Cache-Control: max-age=0');
        $oCsvWriter->setUseBOM(true);
        $oCsvWriter->save('php://output');
        exit();
        */
        
        $oSpreadsheet->getActiveSheet()->setTitle('Report');
        $oSpreadsheet->getActiveSheet()->setAutoFilter($oSpreadsheet->getActiveSheet()->calculateWorksheetDimension());
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($oSpreadsheet);
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($oSpreadsheet, "Xlsx");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="the-tra-truoc.xlsx"');
        $writer->save("php://output");
        exit();
    }
}
