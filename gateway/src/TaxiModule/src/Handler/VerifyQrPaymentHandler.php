<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\QrGeneratorTable;
use TaxiModule\Service\QrGeneratorService;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function json_decode;
use function hash_hmac;
use function time;

class VerifyQrPaymentHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $cardPayTransTable;
    private $clientCardTable;
    private $qrGeneratorTable;
    private $qrGeneratorService;
    private $oMySyslogUdp;
    
    protected $aCardTrans;
    protected $infoQrGenerator;
    protected $aResultData;
    
    public function __construct(
        CompanyTable $companyTable, 
        CardInfoTable $cardInfoTable, 
        CardPayTransTable $cardPayTransTable, 
        ClientCardTable $clientCardTable, 
        QrGeneratorTable $qrGeneratorTable,
        QrGeneratorService $qrGeneratorService,
        MySyslogUdp $oMySyslogUdp
    ) {
        $this->cardInfoTable            = $cardInfoTable;
        $this->companyTable             = $companyTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->clientCardTable          = $clientCardTable;
        $this->qrGeneratorTable         = $qrGeneratorTable;
        $this->qrGeneratorService       = $qrGeneratorService;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.VerifyQrPaymentHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateQr($aRequestParam);
        
        $this->validateTrans($aRequestParam);
        
        $oDateTime = new \Datetime($this->infoQrGenerator['expired_at']);
        $this->aResultData['expired_at']        = $oDateTime->format('Y-m-d H:i:s');
        if ( !empty($this->infoQrGenerator['data_json']) ) {
            $aDataJson = json_decode($this->infoQrGenerator['data_json'], true);
            
            $this->aResultData['request_id']    = isset($aDataJson['trans_id']) ? $aDataJson['trans_id'] : 0;
            $this->aResultData['amount']        = isset($aDataJson['paid_amount']) ? $aDataJson['paid_amount'] : 0;
            $this->aResultData['request_info']  = isset($aDataJson['request_info']) ? $aDataJson['request_info'] : '';
        }
        
        
        $this->oMySyslogUdp->writeData($this->aResultData, 'TaxiModule.VerifyQrPaymentHandler');
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => $this->aResultData
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( !isset($aParam['company_id']) && $aParam['company_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['province_id']) && $aParam['province_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['client_id']) && $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( empty($aParam['data_qr']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['client_id'];
        $sSignature = $sSignature ."|". $aParam['client_phone'];
        $sSignature = $sSignature ."|". $aParam['data_qr'];
        
        $sSignature = hash_hmac("sha256", $sSignature, $infoCompany['external_key']);
        
        //echo $sSignature;
        
        if ( $aParam['signature'] != $sSignature ) {
            $aResult = array(
                'result' => 99,
                'message' => 'Signature không đúng',
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function validateQr($aParam)
    {
        $bolValidQr = $this->qrGeneratorService->checkValid($aParam);
        if ( $bolValidQr == false ) {
            $aResult = array(
                'result' => 26,
                'message' => 'QR thanh toán không phù hợp',
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function validateTrans($aParam)
    {
        $infoQrGenerator = $this->qrGeneratorTable->getDataByDataQr($aParam['data_qr']);
        if ( !isset($infoQrGenerator['id']) ) {
            $aResult = array(
                'result' => 20,
                'message' => 'QR thanh toán không đúng',
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( $infoQrGenerator['status'] == 1 ) {
            $aResult = array(
                'result' => 21,
                'message' => 'Giao dịch này đã thanh toán',
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( $infoQrGenerator['status'] == 2 ) {
            $aResult = array(
                'result' => 22,
                'message' => 'Giao dịch này đã hủy',
            );
            echo json_encode($aResult);
            exit();
        }
        
        $iCurrent = time();
        $oExpiredDateTime = new \Datetime($infoQrGenerator['expired_at']);
        $iExpired = $oExpiredDateTime->getTimestamp();
        
        /*
        $oDateTime = new \Datetime();
        echo $oDateTime->format('Y-m-d H:i:s') . "<br>";
        $oDateTime = new \Datetime($infoQrGenerator['expired_at']);
        echo $oDateTime->format('Y-m-d H:i:s') . "<br>";
        */


        if ( $iCurrent > $iExpired ) {
            $aResult = array(
                'result' => 101,
                'message' => 'Thời gian thanh toán đã hết hiệu lực',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }

        
        $this->infoQrGenerator = $infoQrGenerator;
    }
    
}

