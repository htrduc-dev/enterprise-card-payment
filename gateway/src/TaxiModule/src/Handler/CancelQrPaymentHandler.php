<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardPayTransTable;
use TaxiModule\Model\QrGeneratorTable;
use TaxiModule\Service\QrGeneratorService;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function hash_hmac;

class CancelQrPaymentHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardPayTransTable;
    private $qrGeneratorTable;
    private $qrGeneratorService;
    private $oMySyslogUdp;
    
    protected $trans_type = 3;
    protected $aCardTrans;
    protected $aResultData;
    
    public function __construct(
        CompanyTable $companyTable, 
        CardPayTransTable $cardPayTransTable, 
        QrGeneratorTable $qrGeneratorTable,
        QrGeneratorService $qrGeneratorService,
        MySyslogUdp $oMySyslogUdp
    ) {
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
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.CancelQrPaymentHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateQr($aRequestParam);
        
        $infoQrGenerator = $this->qrGeneratorTable->getDataByDataQr($aRequestParam['data_qr']);
        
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
        
        if ( $iCurrent > $iExpired ) {
            $aResult = array(
                'result' => 101,
                'message' => 'Thời gian thanh toán đã hết hiệu lực',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        $this->qrGeneratorTable->update($infoQrGenerator['id'], ['status' => 2]);
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => []
        );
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
        $sSignature = $sSignature ."|". $aParam['driver_id'];
        $sSignature = $sSignature ."|". $aParam['driver_phone'];
        $sSignature = $sSignature ."|". $aParam['request_id'];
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
    
}

