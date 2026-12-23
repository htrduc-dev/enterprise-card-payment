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
use Laminas\Crypt\Password\Bcrypt;


use function json_encode;
use function hash_hmac;
use function json_decode;
use App\MyLog\MySyslogUdp;


class TokenizationPaymentHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $cardPayTransTable;
    private $clientCardTable;
    private $oMySyslogUdp;
    
    protected $trans_type = 1;
    protected $aCardTrans;
    protected $aResultData;
    protected $infoCard;
    
    public function __construct(
        CompanyTable $companyTable, 
        CardInfoTable $cardInfoTable, 
        CardPayTransTable $cardPayTransTable, 
        ClientCardTable $clientCardTable, 
        MySyslogUdp $oMySyslogUdp
    ) {
        $this->cardInfoTable            = $cardInfoTable;
        $this->companyTable             = $companyTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->clientCardTable          = $clientCardTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.TokenizationPaymentHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateCard($aRequestParam);
        $this->checkClientToken($aRequestParam);
        
        
        $this->aCardTrans['trans_type'] = 1;
        if ( isset($aRequestParam['is_check']) && $aRequestParam['is_check'] == 1 ) { // Kiem tra PIN
            $this->aCardTrans['trans_type'] = 2;
        }
        
        
        $this->aCardTrans['driver_company_id']      = $aRequestParam['company_id'];
        $this->aCardTrans['driver_province_id']     = $aRequestParam['province_id'];
        $this->aCardTrans['client_id']              = $aRequestParam['client_id'];
        $this->aCardTrans['client_phone']           = $aRequestParam['client_phone'];
        $this->aCardTrans['paid_amount']            = $aRequestParam['amount'];
        $this->aCardTrans['trans_id']               = $aRequestParam['request_id'];
        $this->aCardTrans['notes']                  = $aRequestParam['notes'];
        
        $infoRequest = [];
        if ( !empty($aRequestParam['request_info']) ) {
            $infoRequest = json_decode($aRequestParam['request_info'], true);
            $this->aCardTrans['request_info'] = $aRequestParam['request_info'];
            
            $this->aCardTrans['taxi_id'] = isset($infoRequest['taxi_id']) ? $infoRequest['taxi_id'] : 0;
            $this->aCardTrans['taxi_code'] = isset($infoRequest['taxi_code']) ? $infoRequest['taxi_code'] : '';
            $this->aCardTrans['taxi_serial'] = isset($infoRequest['taxi_serial']) ? $infoRequest['taxi_serial'] : '';
            
            $this->aCardTrans['driver_id'] = isset($infoRequest['driver_id']) ? $infoRequest['driver_id'] : 0;
            $this->aCardTrans['driver_phone'] = isset($infoRequest['driver_phone']) ? $infoRequest['driver_phone'] : '';
            $this->aCardTrans['driver_name'] = isset($infoRequest['driver_name']) ? $infoRequest['driver_name'] : '';
            $this->aCardTrans['driver_code'] = isset($infoRequest['driver_code']) ? $infoRequest['driver_code'] : '';
        }
        
        $this->checkProvinceTOT();
        
        $this->aCardTrans['id'] = $this->cardPayTransTable->add($this->aCardTrans);
        if ( isset($this->aCardTrans['id']) && $this->aCardTrans['id'] > 0 ) {
            $aDataFinishTrans = array(
                'card_trans_id' => $this->aCardTrans['id']
            );
            if ( isset($this->aCardTrans['card_type']) && $this->aCardTrans['card_type'] == 1 ) {
                $infoFinishTrans = $this->cardPayTransTable->finishTransactionPrepaid($aDataFinishTrans);
            }
            else {
                $infoFinishTrans = $this->cardPayTransTable->finishTransactionV2($aDataFinishTrans);
            }

            
            if ( isset($infoFinishTrans['result']) ) {
                if ($infoFinishTrans['result'] == 0) {
                    $this->aResultData['trans_id']      = $this->aCardTrans['id'];
                    $this->aResultData['request_id']    = $this->aCardTrans['trans_id'];
                    $this->aResultData['amount']        = $this->aCardTrans['paid_amount'];
                    $this->aResultData['card_name']     = $this->aCardTrans['card_name'];
                    
                    $this->writeFile(json_encode($this->aResultData));
                    
                    $aResult = array(
                        'result' => 0,
                        'message' => 'Thành công',
                        'data' => $this->aResultData
                    );
                }
                else {
                    $aResult = array(
                        'result' => $infoFinishTrans['result'],
                        'message' => $infoFinishTrans['message'],
                        'data' => []
                    );
                }
            }
            else {
                $aResult = array(
                    'result' => 97,
                    'message' => 'Lỗi hệ thống',
                    'data' => []
                );
            }
        }
        else {
            $aResult = array(
                'result' => 97,
                'message' => 'Lỗi hệ thống',
                'data' => []
            );
        }
        
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['province_id'] < 1 ) $checkParam = false;
        if ( $aParam['request_id'] < 1 ) $checkParam = false;
        if ( $aParam['amount'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['request_id'];
        $sSignature = $sSignature ."|". $aParam['card_token'];
        $sSignature = $sSignature ."|". $aParam['amount'];
        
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
            $oBcrypt = new Bcrypt();
            $bolVerifyPin = $oBcrypt->verify($aParam['card_pin'], $infoCard['card_pin']);
            if ( !$bolVerifyPin ) {
                $aResult = array(
                    'result' => 11,
                    'message' => 'Mã PIN không đúng, vui lòng kiểm tra lại',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
        }
        
        
        $aFilter = array(
            'card_id'       => $infoCard['id'],
            'amount'        => $aParam['amount'],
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
        
        $this->aCardTrans['card_id']                = $infoCard['id'];
        $this->aCardTrans['card_number']            = $infoCard['card_number'];
        $this->aCardTrans['card_name']              = $infoCard['card_name'];
        $this->aCardTrans['card_mobile']            = $infoCard['mobile'];
        $this->aCardTrans['card_partner_id']        = $infoCard['card_partner_id'];
        $this->aCardTrans['card_batch_id']          = $infoCard['card_batch_id'];
        $this->aCardTrans['card_type']              = $infoCard['card_type'];
        $this->aCardTrans['card_company_id']        = $infoCard['company_id'];
        $this->aCardTrans['card_province_id']       = $infoCard['province_id'];
        $this->aCardTrans['card_agency_id']         = $infoCard['agency_id'];
        $this->aCardTrans['department_id']          = $infoCard['department_id'];
        $this->aCardTrans['staff_id']               = $infoCard['staff_id'];
        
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
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Token Pay : ". $str ."\n";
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

