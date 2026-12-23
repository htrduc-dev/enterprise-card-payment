<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Service\CardManager;
use TaxiModule\Model\PartnerStaffTable;
use TaxiModule\Model\OtpTable;

use function json_encode;
use function date;
use App\MyLog\MySyslogUdp;

class TokenCheckHandler implements RequestHandlerInterface
{
    
    private $companyTable;
    private $cardInfoTable;
    private $partnerStaffTable;
    private $otpTable;
    private $oMySyslogUdp;
    
    protected $infoCard;
    
    public function __construct(CompanyTable $companyTable, CardInfoTable $cardInfoTable, PartnerStaffTable $partnerStaffTable, OtpTable $otpTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->partnerStaffTable        = $partnerStaffTable;
        $this->otpTable                 = $otpTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.TokenCheckHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateCard($aRequestParam);
        //$this->addCustomer($aRequestParam);
        
        
        $aDataOtp = array(
            'company_id'    => $aRequestParam['company_id'],
            'phone'         => $this->infoCard['mobile'],
            'card_id'       => $this->infoCard['id'],
            'object_id'     => $this->infoCard['id'],
        );
        $iDataId = $this->sendOtp($aDataOtp);
        
        
        $aResultData = [
            'data_id'           => $iDataId,
            'mobile'            => $this->infoCard['mobile'],
        ];
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => $aResultData
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( !isset($aParam['company_id']) || $aParam['company_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['client_id']) || $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( empty($aParam['client_name']) ) $checkParam = false;
        if ( empty($aParam['card_number']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['client_id'];
        $sSignature = $sSignature ."|". $aParam['client_name'];
        $sSignature = $sSignature ."|". $aParam['client_phone'];
        $sSignature = $sSignature ."|". $aParam['card_number'];
        
        $sSignature = hash_hmac("sha256", $sSignature, $infoCompany['external_key']);
        
        /*
        echo $sSignature ."<br>";
        echo $infoCompany['external_key'] ."<br>";
        echo $sSignature;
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
    
    protected function validateCard($aParam)
    {
        $oCardManager = new CardManager();
        $sCardToken = $oCardManager->encryptV2($aParam['card_number']);
        $infoCard = $this->cardInfoTable->getDataByToken($sCardToken);
        
        if ( !isset($infoCard['id']) ) {
            $sCardToken = $oCardManager->encrypt($aParam);
            $infoCard = $this->cardInfoTable->getDataByToken($sCardToken);
        }
       
        
        if ( !isset($infoCard['id']) ) {
            $aResult = array(
                'result' => 10,
                'message' => 'Thẻ này không tồn tại trên hệ thống, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }

        if ( $infoCard['card_type'] == 0 ) {
            if ( empty($infoCard['mobile']) ) {
                $aResult = array(
                    'result' => 17,
                    'message' => 'Thẻ chưa được gán với SĐT',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
        }
        else {
            if ( empty($infoCard['mobile']) ) {
                $infoCard['mobile'] = $aParam['client_phone'];
            }
        }

        
        $aFilter = array(
            'company_id'    => $infoCard['company_id'],
            'card_id'       => $infoCard['id'],
        );
        $infoValidData = $this->cardInfoTable->validateToken($aFilter);
        if ( $infoValidData['result'] != 0 ) {
            $aResult = array(
                'result' => $infoValidData['result'],
                'message' => $infoValidData['message'],
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        /*
        $aFilterClient = array(
            'client_phone'  => $aParam['client_phone'],
            'company_id'    => $aParam['company_id'],
            'card_id'       => $infoCard['id'],
        );
        $infoClientCard = $this->clientCardTable->checkExist($aFilterClient);
        */
        
        
        $aFilterPartnerStaff = array(
            'company_id'        => $aParam['company_id'],
            'card_partner_id'   => $infoCard['card_partner_id'],
            'card_mobile'       => $aParam['client_phone'],
        );
        $this->infoPartnerStaff = $this->partnerStaffTable->getDataV2($aFilterPartnerStaff);
        if ( $infoCard['is_external'] == 0 ) {
            if ( !isset($this->infoPartnerStaff['id']) ) {
                $aResult = array(
                    'result' => 13,
                    'message' => 'Thẻ này chỉ được sử dụng cho nhân viên nội bộ công ty',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
        }
        
        
        $this->infoCard = $infoCard;
    }
    
    protected function sendOtp($aDataOtp)
    {
        $aDataOtp['change_type']    = 1;
        $aDataOtp['otp_code']       = mt_rand(1000, 9999);
        //$aDataOtp['otp_code'] = '0000';
        
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT5M');
        $oCurrentDateTime->add($interval);
        $aDataOtp['expired_at'] = $oCurrentDateTime->format('Y-m-d H:i:s');
        
        
        $iDataId = $this->otpTable->add($aDataOtp);
        
        
        if ( !empty($aDataOtp['phone']) ) {
            
            $sContent = 'ECARD: thong tin dich vu OTP cua quy khach la '. $aDataOtp['otp_code'];
            $sSignature = $aDataOtp['phone'] . getenv('SMS_GATEWAY_SECRET');
            $sSignature = strtoupper(md5($sSignature));
            
            $aDataSms = array(
                'phone'         => $aDataOtp['phone'],
                'content'       => $sContent,
                'server_id'     => 1,
                'signature'     => $sSignature,
            );
            
            $oClient = new \Laminas\Http\Client();
            $oClient->setOptions(array(
                'sslverifypeer' => false
            ));
            
            $sUrl = getenv('SMS_GATEWAY_URL');
            
            $oClient->setUri($sUrl);
            $oClient->setParameterPost($aDataSms);
            $oClient->setMethod('POST');
            
            $oResponse = $oClient->send();
        }
        
        
        return $iDataId;
    }
    
    protected function writeFile($str)
    {
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Token check: ". $str ."\n";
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

