<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Model\QrGeneratorTable;
use TaxiModule\Service\QrGeneratorService;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function json_decode;
use function hash_hmac;

class CreateQrPaymentHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $cardPayTransTable;
    private $qrGeneratorTable;
    private $qrGeneratorService;
    private $oMySyslogUdp;
    
    protected $trans_type = 3;
    protected $aCardTrans;
    protected $aResultData;
    
    public function __construct(
        CompanyTable $companyTable, 
        CardInfoTable $cardInfoTable, 
        CardPayTransTable $cardPayTransTable, 
        QrGeneratorTable $qrGeneratorTable,
        QrGeneratorService $qrGeneratorService,
        MySyslogUdp $oMySyslogUdp
    ) {
        $this->cardInfoTable            = $cardInfoTable;
        $this->companyTable             = $companyTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->qrGeneratorTable         = $qrGeneratorTable;
        $this->qrGeneratorService       = $qrGeneratorService;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.CreateQrPaymentHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT5M');
        $oCurrentDateTime->add($interval);

        
        $aQrGenerator = [
            'company_id'        => $aRequestParam['company_id'],
            'province_id'       => $aRequestParam['province_id'],
            'type'              => 1,
            'data_qr'           => '',
            'status'            => 0,
            'data_json'         => '',
            'expired_at'        => $oCurrentDateTime->format('Y-m-d H:i:s')
        ];
        
        $aResultQrGenerator = $this->qrGeneratorService->generate($aQrGenerator);
        if ( !empty($aResultQrGenerator['data_qr']) ) {
            $aQrGenerator['data_qr'] = $aResultQrGenerator['data_qr'];
            $aResultQrGenerator['expired_at'] = $aQrGenerator['expired_at'];
        }
        
        $aDataJson = [
            'trans_type'            => $this->trans_type,
            'driver_company_id'     => $aRequestParam['company_id'],
            'driver_province_id'    => $aRequestParam['province_id'],
            'paid_amount'           => $aRequestParam['amount'],
            'trans_id'              => $aRequestParam['request_id'],
            'notes'                 => $aRequestParam['notes'],
        ];
        
        $infoRequest = [];
        if ( !empty($aRequestParam['request_info']) ) {
            $infoRequest = json_decode($aRequestParam['request_info'], true);
            
            $aDataJson['request_info']   = $aRequestParam['request_info'];
            
            $aDataJson['taxi_id']        = isset($infoRequest['taxi_id']) ? $infoRequest['taxi_id'] : 0;
            $aDataJson['taxi_code']      = isset($infoRequest['taxi_code']) ? $infoRequest['taxi_code'] : '';
            $aDataJson['taxi_serial']    = isset($infoRequest['taxi_serial']) ? $infoRequest['taxi_serial'] : '';
            
            $aDataJson['driver_id']      = isset($infoRequest['driver_id']) ? $infoRequest['driver_id'] : 0;
            $aDataJson['driver_phone']   = isset($infoRequest['driver_phone']) ? $infoRequest['driver_phone'] : '';
            $aDataJson['driver_name']    = isset($infoRequest['driver_name']) ? $infoRequest['driver_name'] : '';
            $aDataJson['driver_code']    = isset($infoRequest['driver_code']) ? $infoRequest['driver_code'] : '';
        }
        
        $aQrGenerator['data_json'] = json_encode($aDataJson);
        $id = $this->qrGeneratorTable->add($aQrGenerator);
        
        $aResult = array(
            'result'    => 0,
            'message'   => 'Thành công',
            'data'      => $aResultQrGenerator
        );
        $this->oMySyslogUdp->writeData($aResult, 'TaxiModule.CreateQrPaymentHandler');
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( !isset($aParam['company_id']) && $aParam['company_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['province_id']) && $aParam['province_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['driver_id']) && $aParam['driver_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['driver_phone']) ) $checkParam = false;
        if ( !isset($aParam['request_id']) && $aParam['request_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['amount']) && $aParam['amount'] < 1000 ) $checkParam = false;
        if ( empty($aParam['signature']) ) $checkParam = false;
        
        if ( $checkParam == false ) {
            $aResult = array(
                'result' => 100 ,
                'message' => 'Thông tin không hợp lệ, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function checkSignature($aParam)
    {
        $infoCompany = $this->companyTable->getData($aParam['company_id']);
        
        $sSignature = $aParam['company_id'];
        $sSignature = $sSignature ."|". $aParam['province_id'];
        $sSignature = $sSignature ."|". $aParam['driver_id'];
        $sSignature = $sSignature ."|". $aParam['driver_phone'];
        $sSignature = $sSignature ."|". $aParam['request_id'];
        $sSignature = $sSignature ."|". $aParam['amount'];
        
        $sSignature = hash_hmac("sha256", $sSignature, $infoCompany['external_key']);
        
        /*
        echo $sSignature ."<br>";
        echo $infoCompany['external_key'] ."<br>";
        echo $aParam['signature'];
        */
        
        if ( $aParam['signature'] != $sSignature ) {
            $aResult = array(
                'result' => 99,
                'message' => 'Signature không đúng',
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
   
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Create QR Payment : ". $str ."\n";
        }
        
        if ( !is_dir($sPath) ) {
            mkdir($sPath, 0777, true);
        }
        
        $sFile = $sPath .'/'. date('Ymd') .'.txt';
        
        $myfile = fopen($sFile, "a+") or die("Unable to open file!");
        
        fwrite($myfile, $str);
        fclose($myfile);
    }
}

