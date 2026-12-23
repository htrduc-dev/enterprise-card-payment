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
use TaxiModule\Service\CardManager;
use TaxiModule\Model\QrGeneratorTable;
use TaxiModule\Service\QrGeneratorService;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function json_decode;
use function hash_hmac;

class FinishQrPaymentHandler implements RequestHandlerInterface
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
    protected $infoCard;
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
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.FinishQrPaymentHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateQr($aRequestParam);
        
        if ( !empty($this->infoQrGenerator['data_json']) ) {
            $aDataJson = json_decode($this->infoQrGenerator['data_json'], true);
            
            $this->aCardTrans['data_qr']                = $this->infoQrGenerator['data_qr'];
            
            $this->aCardTrans['trans_type']             = isset($aDataJson['trans_type']) ? $aDataJson['trans_type'] : 0;
            $this->aCardTrans['driver_company_id']      = isset($aDataJson['driver_company_id']) ? $aDataJson['driver_company_id'] : 0;
            $this->aCardTrans['driver_province_id']     = isset($aDataJson['driver_province_id']) ? $aDataJson['driver_province_id'] : 0;
            $this->aCardTrans['paid_amount']            = isset($aDataJson['paid_amount']) ? $aDataJson['paid_amount'] : 0;
            $this->aCardTrans['trans_id']               = isset($aDataJson['trans_id']) ? $aDataJson['trans_id'] : 0;
            $this->aCardTrans['notes']                  = isset($aDataJson['notes']) ? $aDataJson['notes'] : '';
            
            $infoRequest = [];
            if ( !empty($aDataJson['request_info']) ) {
                $infoRequest = json_decode($aDataJson['request_info'], true);
                
                $this->aCardTrans['request_info']   = $aDataJson['request_info'];
                
                $this->aCardTrans['taxi_id']        = isset($infoRequest['taxi_id']) ? $infoRequest['taxi_id'] : 0;
                $this->aCardTrans['taxi_code']      = isset($infoRequest['taxi_code']) ? $infoRequest['taxi_code'] : '';
                $this->aCardTrans['taxi_serial']    = isset($infoRequest['taxi_serial']) ? $infoRequest['taxi_serial'] : '';
                
                $this->aCardTrans['driver_id']      = isset($infoRequest['driver_id']) ? $infoRequest['driver_id'] : 0;
                $this->aCardTrans['driver_phone']   = isset($infoRequest['driver_phone']) ? $infoRequest['driver_phone'] : '';
                $this->aCardTrans['driver_name']    = isset($infoRequest['driver_name']) ? $infoRequest['driver_name'] : '';
                $this->aCardTrans['driver_code']    = isset($infoRequest['driver_code']) ? $infoRequest['driver_code'] : '';
            }
        }
        else {
            $aResult = array(
                'result'    => 97,
                'message'   => 'Lỗi cập nhật dữ liệu',
                'data'      => []
            );
        }
        
        //-- Check Valid Card
        $this->validateCard($aRequestParam);
        
        $this->aCardTrans['client_id']          = $aRequestParam['client_id'];
        $this->aCardTrans['client_phone']       = $aRequestParam['client_phone'];
        $this->aCardTrans['card_id']            = $this->infoCard['id'];
        $this->aCardTrans['card_number']        = $this->infoCard['card_number'];
        $this->aCardTrans['card_name']          = $this->infoCard['card_name'];
        $this->aCardTrans['card_mobile']        = $this->infoCard['mobile'];
        $this->aCardTrans['card_partner_id']    = $this->infoCard['card_partner_id'];
        $this->aCardTrans['card_batch_id']      = $this->infoCard['card_batch_id'];
        $this->aCardTrans['card_type']          = $this->infoCard['card_type'];
        $this->aCardTrans['card_company_id']    = $this->infoCard['company_id'];
        $this->aCardTrans['card_province_id']   = $this->infoCard['province_id'];
        $this->aCardTrans['card_agency_id']     = $this->infoCard['agency_id'];
        $this->aCardTrans['department_id']      = $this->infoCard['department_id'];
        $this->aCardTrans['staff_id']           = $this->infoCard['staff_id'];
        
        $this->checkClientToken($aRequestParam);
        $this->checkProvinceTOT();
        
        
        $this->aCardTrans['id'] = $this->cardPayTransTable->add($this->aCardTrans);
        
        
        $aDataFinishTrans = array(
            'card_trans_id' => $this->aCardTrans['id']
        );
        if ( isset($this->aCardTrans['card_type']) && $this->aCardTrans['card_type'] == 1 ) {
            $infoFinishTrans = $this->cardPayTransTable->finishTransactionPrepaid($aDataFinishTrans);
        }
        else {
            $infoFinishTrans = $this->cardPayTransTable->finishTransactionV2($aDataFinishTrans);
        }
        $this->oMySyslogUdp->writeData($infoFinishTrans, 'TaxiModule.FinishQrPaymentHandler');
        
        if ( isset($infoFinishTrans['result']) ) {
            if ($infoFinishTrans['result'] == 0) {
                $this->aResultData['trans_id']      = $this->aCardTrans['id'];
                $this->aResultData['request_id']    = $this->aCardTrans['trans_id'];
                $this->aResultData['amount']        = $this->aCardTrans['paid_amount'];
                $this->aResultData['card_name']     = $this->aCardTrans['card_name'];
                
                $this->qrGeneratorTable->update($this->infoQrGenerator['id'], ['status' => 1]);
                $aResult = array(
                    'result'    => 0,
                    'message'   => 'Thành công',
                    'data'      => $this->aResultData
                );
            }
            else {
                $this->qrGeneratorTable->update($this->infoQrGenerator['id'], ['status' => 2]);
                $aResult = array(
                    'result'    => $infoFinishTrans['result'],
                    'message'   => $infoFinishTrans['message'],
                    'data'      => []
                );
            }
        }
        else {
            $aResult = array(
                'result'    => 97,
                'message'   => 'Lỗi hệ thống',
                'data'      => []
            );
        }
        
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
        if ( empty($aParam['card_token']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['card_token'];
        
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
    
    protected function validateCard($aParam)
    {
        $infoCard = $this->cardInfoTable->getDataByToken($aParam['card_token']);
        
        if ( !isset($infoCard['id']) ) {
            $aResult = array(
                'result' => 10,
                'message' => 'Thẻ này không tồn tại trên hệ thống, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( isset($aParam['is_check']) && $aParam['is_check'] == 1 ) {
            $oBcrypt = New \Laminas\Crypt\Password\Bcrypt();
            $bolVerifyPin = $oBcrypt->verify($aParam['card_pin'], $infoCard['card_pin']);
            if ( !$bolVerifyPin ) {
                $aResult = array(
                    'result' => 102,
                    'message' => 'Mã PIN không đúng, vui lòng kiểm tra lại',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
        }
        
        
        $aFilter = array(
            'card_id'       => $infoCard['id'],
            'amount'        => $this->aCardTrans['paid_amount'],
        );
        $infoValidData = $this->cardInfoTable->validatePayment($aFilter);
        if ( $infoValidData['result'] != 0 ) {
            $aResult = array(
                'result' => $infoValidData['result'],
                'message' => $infoValidData['message'],
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        
        $this->infoCard = $infoCard;
    }
    
    protected function checkClientToken($aParam)
    {
        $aFilterClientCard = array(
            'client_phone'  => $aParam['client_phone'],
            'company_id'    => $aParam['company_id'],
            'card_id'       => $this->infoCard['id'],
        );
        $infoClientCard = $this->clientCardTable->getDataV2($aFilterClientCard);
        
        if ( !isset($infoClientCard['id']) ) {
            $aResult = array(
                'result'    => 18,
                'message'   => 'Thẻ chưa được liên kết với tài khoản',
                'data'      => []
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function checkProvinceTOT()
    {
        $bolCheckProvinceTOT = true;
        $iCardProvinceId    = $this->aCardTrans['card_province_id'];
        $iDriverProvinceId  = $this->aCardTrans['driver_province_id'];
        
        if ( $iCardProvinceId == 99 ) {
            if ( $iDriverProvinceId == 99 ) {
                $bolCheckProvinceTOT = true;
            }
            else {
                $bolCheckProvinceTOT = false;
            }
        }
        
        if ( $iDriverProvinceId == 99 ) {
            if ( $iCardProvinceId == 99 ) {
                $bolCheckProvinceTOT = true;
            }
            else {
                $bolCheckProvinceTOT = false;
            }
        }
        
        if ( $bolCheckProvinceTOT == false ) {
            $aResult = array(
                'result'    => 23,
                'message'   => 'Giao dịch không thực hiệc được trên đơn vị đối tác',
                'data'      => []
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    
}

