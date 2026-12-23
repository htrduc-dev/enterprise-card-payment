<?php

namespace Base\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

// use Base\Model\ClientCardTable;
use Base\Model\CardPartnerStatementTable;
use Card\Model\CardPayTransTable;
use Base\Export\StatementExport;
use Base\Model\StatementDateTable;

class StatementController extends AbstractActionController
{
    private $cpStatementTable;
    private $cardPayTransTable;
    private $statementDateTable;

    public function __construct(
        CardPartnerStatementTable $cpStatementTable,
        CardPayTransTable $cardPayTransTable,
        StatementDateTable $statementDateTable
    ) {
        $this->cpStatementTable     = $cpStatementTable;
        $this->cardPayTransTable    = $cardPayTransTable;
        $this->statementDateTable    = $statementDateTable;
    }

    public function indexAction() // cho statement gan nhat
    {
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'card_partner_id'   => $this->CurrentAccount()->id,
            'statement_id'      => (int)$this->params()->fromQuery('statement_id', 0)
        );
        
        $infoData = $this->cpStatementTable->getData($aFilterData);
        
        $sRangeDate = '';
        if ( !empty($infoData->deb_statement_fdate) && !empty($infoData->deb_statement_tdate) ) {
            $oDateTime = new \DateTime($infoData->deb_statement_fdate);
            $sRangeDate = $oDateTime->format('d-m-Y H:i:s');
            
            $oDateTime = new \DateTime($infoData->deb_statement_tdate);
            $oDateTime->modify("-1 second");
            $sRangeDate = $sRangeDate .' -- '. $oDateTime->format('d-m-Y H:i:s');
        }
        
        return new ViewModel([
            'infoData'              => $infoData,
            'sRangeDate'            => $sRangeDate,
        ]);
    }
    
    public function listAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'card_partner_id'   => $this->CurrentAccount()->id,

            'status'                    => $this->params()->fromQuery('status', -1),
            'date_range'                => $this->params()->fromQuery('date_range'),

        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpStatementTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionStatementDate = $this->optionStatementDate($aFilter);

        $optionStatus = $this->optionLocalStatus();

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionStatus'              => $optionStatus,
            'optionStatementDate'            => $optionStatementDate,
        ]);
    }

    protected function optionStatementDate($aFilter)
    {
        $aResult = [];
        $aData = $this->statementDateTable->getOption($aFilter);
        foreach ($aData as $item) {

            $sKey = $item->statement_fdate . '::' . $item->statement_tdate;
            $sVal = '';

            if (!empty($item->statement_fdate)) {
                $oDateTime = new \DateTime($item->statement_fdate);
                $sVal = $oDateTime->format('d-m-Y H:i:s');
            }

            if (!empty($item->statement_tdate)) {
                $oDateTime = new \DateTime($item->statement_tdate);
                $oDateTime->modify("-1 second");
                $sVal = $sVal . ' -- ' . $oDateTime->format('d-m-Y H:i:s');
            }

            $aResult[$sKey] = $sVal;
        }

        return $aResult;
    }


    public function exportTransAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'        => $infoAccount->company_id,
            'province_id'       => $infoAccount->province_id,
            'card_partner_id'   => $infoAccount->id,
            'statement_id'      => (int)$this->params()->fromQuery('statement_id', 0)
        );
        
        $infoStatement = $this->cpStatementTable->getDataReport($aFilter);
        
        if ( isset($infoStatement['id']) ) {
            
            $oDateTime = new \DateTime($infoStatement['statement_date']);
            $sFilename = 'ky-sao-ke-'. $infoStatement['contract_code_postpaid'] ."-". $oDateTime->format('m-Y') .".xlsx";
            
            $sFile = $_SERVER['DOCUMENT_ROOT'];
            $sFile = $sFile . DIRECTORY_SEPARATOR . 'files';
            $sFile = $sFile . DIRECTORY_SEPARATOR . 'sao-ke';
            $sFile = $sFile . DIRECTORY_SEPARATOR . (int)$oDateTime->format('y');
            $sFile = $sFile . DIRECTORY_SEPARATOR . (int)$oDateTime->format('m');
            $sFile = $sFile . DIRECTORY_SEPARATOR . $sFilename;
            
            if ( file_exists($sFile) ) {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader("Xlsx");
                $spreadsheet = $reader->load($sFile);
                
                $oWriter = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment;filename="'. $sFilename .'"');
                header('Cache-Control: max-age=0');
                header('Cache-Control: max-age=1');
                
                header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
                header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
                header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
                header('Pragma: public'); // HTTP/1.0
                
                $oWriter->save('php://output');
                exit();
            }
            else {
                $oDateTime = new \DateTime($infoStatement->deb_statement_tdate);
                $oDateTime->modify("-1 second");
                $sToDate = $oDateTime->format('Y-m-d H:i:s');
                
                $aFilter['from-date']   = $infoStatement['deb_statement_fdate'];
                $aFilter['to-date']     = $sToDate;
                $aFilter['act']         = 2;
                $aResult = $this->cardPayTransTable->getListDetailStatement($infoAccount, $aFilter);
                
                $optionProvince         = $this->CommonOption()->optionProvince();
                $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
                
                $aOption = array(
                    'filter'                        => $aFilter,
                    'optionProvince'                => $optionProvince,
                    'optionProvinceCode'            => $optionProvinceCode,
                );
                
                $oCardTransExport = new StatementExport();
                $oCardTransExport->exportDetailStatement($aResult, $infoStatement, $aOption);
            }
            
            
            /*
            $oDateTime = new \DateTime($infoStatement->deb_statement_tdate);
            $oDateTime->modify("-1 second");
            $sToDate = $oDateTime->format('Y-m-d H:i:s');
            
            $aFilter['from-date']   = $infoStatement['deb_statement_fdate'];
            $aFilter['to-date']     = $sToDate;
            $aFilter['act']         = 2;
            $aResult = $this->cardPayTransTable->getListDetailStatement($infoAccount, $aFilter);
            
            $optionProvince         = $this->CommonOption()->optionProvince();
            $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
            
            $aOption = array(
                'filter'                        => $aFilter,
                'optionProvince'                => $optionProvince,
                'optionProvinceCode'            => $optionProvinceCode,
            );
            
            $oCardTransExport = new StatementExport();
            $oCardTransExport->exportDetailStatement($aResult, $infoStatement, $aOption);
            */

        }
        
        exit();
    }
    
    public function optionProvince($aFilter)
    {
        $aResult = [];

        $aData = $this->cardPayTransTable->getOptionProvince($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }

        return $aResult;
    }
    protected function optionLocalStatus()
    {
        return array(
            '0' => 'Hóa đơn khởi tạo',
            '1' => 'Hóa đơn chờ thanh toán',
            '2' => 'Hóa đơn đã thanh toán',
        );
    }

    public function updateStatusAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData      = $oRequest->getPost()->toArray();
            $id         = isset($aData['id']) ? (int)$aData['id'] : 0;

            $aFilterData = array(
                'company_id'                => $this->CurrentAccount()->company_id,
                'province_id'               => $this->CurrentAccount()->province_id,
                'card_partner_id'           => $this->CurrentAccount()->id,
                'id'                        => $id,
            );

            $infoData = $this->cpStatementTable->getDataV2($aFilterData);

            // echo "<pre>";
            // print_r($infoData);
            // echo "</pre>";
            // exit();

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            if ($infoData->status == 0) {
                $aUpdateData = array('status' => 1);
            }

            $this->cpStatementTable->update($id, $aUpdateData);

            echo 1;
            exit();
        }
        echo -1;
        exit();
    }

    public function payInvoiceAction()
    {
        if ($this->getRequest()->isPost()) {

            echo 1;
            exit();

            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'id'                => $this->CurrentAccount()->id,
            );

            $infoData = $this->cardPartnerTable->getDataV2($aFilterData);

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            $aData = $this->getRequest()->getPost()->toArray();

            if ($aData['amount'] > 0 && $aData['amount'] <= $infoData->partner_debt) {

                $insertData['company_id']               = $this->CurrentAccount()->company_id;
                $insertData['province_id']              = $this->CurrentAccount()->province_id;
                $insertData['card_partner_id']          = $this->CurrentAccount()->id;
                $insertData['agency_id']                = $this->CurrentAccount()->id;
                $insertData['old_balance']              = $infoData['partner_debt'];
                $insertData['balance']                  = $aData['amount'];
                $insertData['new_balance']              = $infoData['partner_debt'] - $aData['amount'];
                $insertData['created_date']             = date("Y-m-d H:i:s");
                $insertData['pay_type']                 = 1;

                $lastInsertData = $this->cardPartnerPaymentTable->add($insertData);

                // echo "<pre>";
                // print_r($lastInsertData);
                // echo "</pre>";
                // exit();

                // Cổng thanh toán VnPay
                $order_id       = $lastInsertData->id;
                $order_desc     = 'Thanh toán công nợ';
                $order_type     = 'billpayment';
                $amount         = $lastInsertData->balance;
                $sKey           = getenv('VNPAY_HASH_SECRET');
                $str            = $order_id . $sKey . $amount;

                //$web_url 		= 'http://partner.local/base-partner';
                //$web_ipn_url 	= 'http://partner.local/api-pay-partner';

                $web_url            = 'http://portal.ecard.localhost/account/card-partner';
                // $web_ipn_url        = 'http://portal.ecard.localhost/account/api-pay';
                $sSignature         = strtoupper(md5($str));

                $url = getenv('VNPAY_GATEWAY_URL');
                $data = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'province_id'       => $this->CurrentAccount()->province_id,

                    'order_id'          => $order_id,
                    'order_desc'        => $order_desc,
                    'order_type'        => $order_type,
                    'amount'            => $amount,
                    'web_url'           => $web_url,
                    // 'web_ipn_url'       => $web_ipn_url,
                    'signature'         => $sSignature,
                );

                // use key 'http' even if you send the request to https://...
                $options = array(
                    'http' => array(
                        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                        'method' => 'POST',
                        'content' => http_build_query($data),
                    ),
                );

                $context = stream_context_create($options);
                $reponse = file_get_contents($url, false, $context);

                // echo "<pre>";
                // print_r(json_encode($reponse));
                // echo "</pre>";
                // exit();

                echo json_encode($reponse);
            } else {
                echo 'Số tiền thanh toán không hợp lệ';
                exit();
            }
        }
        exit();
    }
}
