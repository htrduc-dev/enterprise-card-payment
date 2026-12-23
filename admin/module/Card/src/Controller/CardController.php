<?php
namespace Card\Controller;

use Card\Service\CardManager;
use Laminas\Mvc\Controller\AbstractActionController;
use Card\Model\CardInfoTable;
use CardPartner\Model\CardPartnerTable;
use Laminas\View\Model\JsonModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

//use Application\Service\SendMailer;

class CardController extends AbstractActionController
{
    private $cardInfoTable;
    private $cardPartnerTable;
    private $cardManager;
    
    public function __construct(CardInfoTable $cardInfoTable, CardPartnerTable $cardPartnerTable, CardManager $cardManager)
    {
        $this->cardInfoTable = $cardInfoTable;
        $this->cardPartnerTable = $cardPartnerTable;
        $this->cardManager = $cardManager;
    }
    
    public function indexAction()
    {
        /*
        $aFilter['company_id'] = $this->CurrentAccount()->company_id;
        $infoCardBank = $this->cardInfoTable->getDataCardBank($aFilter);
        
        echo "<pre>";
        print_r($infoCardBank);
        echo "</pre>";
        exit();
        */
        

        $aCard = [];
        $aData = $this->cardInfoTable->getListOld01();
        foreach ($aData as $row) {
            $sCardToken = $row['card_token'];
            if ( !empty($sCardToken) ) {
                $sData = $this->cardManager->decryptV2($sCardToken);
                $row['card_number_full'] = $sData;
            }
            $aCard[] = $row;
        }

        //echo "<pre>";
        //print_r($aCard);
        //echo "</pre>";
        $this->export($aCard);
        
        echo "Module Card";
        exit();
    }
    
    public function searchPartnerAction()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        $sFunc      = $this->params()->fromQuery('func', '');
        $iCardType  = (int)$this->params()->fromQuery('card_type', -1);
        
        if ( !empty($sKeyword) ) {
            $aFilter = array(
                'province_id'       => $this->CurrentAccount()->province_id,
                'keyword'           => $sKeyword,
                'func'              => $sFunc,
                'card_type'         => $iCardType
            );
            
            $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardPartnerTable->searchPartner($infoAccount, $aFilter);
        }
        
        return new JsonModel($aResult);
    }
    
    public function searchPartnerCardAction()
    {
        $aResult    = array();
        $sKeyword   = $this->params()->fromQuery('keyword');
        $iCardType  = (int)$this->params()->fromQuery('card_type', -1);
        $iVer       = (int)$this->params()->fromQuery('ver', 0);
        
        if ( !empty($sKeyword) ) {
            $aFilter = array(
                'keyword'           => $sKeyword,
                'card_type'         => $iCardType,
                'ver'               => $iVer,
            );
            
            $infoAccount = $this->CurrentAccount();
            $aResult = $this->cardPartnerTable->searchPartnerCard($infoAccount, $aFilter);
        }
        
        return new JsonModel($aResult);
    }
    
    /*
    public function sendMailAction()
    {
        
        $sDestination = $_SERVER['DOCUMENT_ROOT'];
        $sDestination = $sDestination . DIRECTORY_SEPARATOR . 'mail-img' ;
        
        if ( !is_dir($sDestination) ) {
            mkdir($sDestination, 0777, true);
        }
        
        $uri = $this->getRequest()->getUri();
        
        $sImgName = microtime() .".jpg";
        $sImgName = str_replace(' ', '-', $sImgName);
        
        $sUrlImg = 'http://' . $uri->getHost() . '/mail-img/' . $sImgName;
        $sDestination = $sDestination . "/" . $sImgName;
        
        $savefile = @file_put_contents($sDestination, base64_decode(explode(",", $_POST['data'])[1]));
        
        $html = $this->tempaleMail($sUrlImg);
        
        $sEmail = isset($_POST['client_email']) ? trim($_POST['client_email']) : '';
        
        if ( !empty($sEmail) ) {
            $oSendMailer = new SendMailer();
            $oSendMailer->setMailTo($sEmail);
            $oSendMailer->setBody($html);
            $oSendMailer->send();
            echo "00";
        }
        else {
            echo "01";
        }
        exit;
    }
    
    protected function tempaleMail($sImg)
    {
        $html = '
            <table style="table-layout: fixed; background-color: #ffffff;" width="750" cellspacing="0" cellpadding="0" border="0" bgcolor="#FFFFFF">
                <tbody>
                    <tr>
        				<td style="font-size: 28px; margin: 0px; font-family: Arial, sans-serif; font-weight: normal; line-height: 19px; color: #478fca; padding-bottom: 10px; padding-top: 15px;" valign="top" align="left">
           					Chào bạn
        				</td>
        			</tr>
                    <tr>
        				<td style="font-family: Arial, sans-serif; line-height: 40px; color: #444444; font-size: 15px; font-weight: bold;" valign="top" align="left">
           					Hệ thống gửi bạn thông tin thẻ:
        				</td>
        			</tr>
                    <tr>
        				<td style="font-family: Arial, sans-serif; line-height: 19px; color: #444444;  valign="top" align="left">
           					<img src="'. $sImg .'" width="700">
        				</td>
        			</tr>
                    <tr>
        				<td style="font-family: Arial, sans-serif; line-height: 40px; color: #444444; font-size: 15px; font-weight: bold;" valign="top" align="left">
           					Trân trọng.
        				</td>
        			</tr>
                <tbody>
            </table>
        ';
        return $html;
    }
    */

    public function export($aData)
    {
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


        $iOffset = 1;
        $stt = 0;
        foreach ($aData as $item) {
            $stt++;

            $oActiveSheet->setCellValue('A'.$iOffset, $item['card_number_full']);
            $oActiveSheet->setCellValue('B'.$iOffset, $item['card_name']);
            $oActiveSheet->setCellValue('C'.$iOffset, $item['mobile']);
            $oActiveSheet->setCellValue('D'.$iOffset, $item['issued_date']);
            $oActiveSheet->setCellValue('E'.$iOffset, $item['expiry_date']);
            $oActiveSheet->setCellValue('F'.$iOffset, '');
            $oActiveSheet->setCellValue('G'.$iOffset, $item['card_limit']);
            $oActiveSheet->setCellValue('H'.$iOffset, $item['card_limit_day']);

            $iOffset++;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="danh-sach-the-01.xlsx"');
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

