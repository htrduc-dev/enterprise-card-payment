<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\OtpTable;
use TaxiModule\Service\CommonManager;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function hash_hmac;

class SendOtpHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $otpTable;
    private $oMySyslogUdp;
    
    protected $_limit_msg = 3;
    protected $aResultData = [];
    
    public function __construct(CompanyTable $companyTable, CardInfoTable $cardInfoTable, OtpTable $otpTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->otpTable                 = $otpTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.SendOtpHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->checkLimitMsg($aRequestParam);
        
        
        if ( $aRequestParam['change_type'] == 1 ) {
            $this->validateCard($aRequestParam);
        }
        
        if ( empty($this->aResultData['phone']) ) {
            $this->aResultData['phone'] = $aRequestParam['phone'];
        }
        
        $aDataOtp = array(
            'company_id'        => $aRequestParam['company_id'],
            'phone'             => $this->aResultData['phone'],
            'object_id'         => isset($aRequestParam['object_id']) ? (int)$aRequestParam['object_id'] : 0,
        );
        $this->sendOtp($aDataOtp);
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => $this->aResultData,
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( !isset($aParam['company_id']) || $aParam['company_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['phone']) ) $checkParam = false;
        if ( !isset($aParam['request_type']) || $aParam['request_type'] < 1 ) $checkParam = false;
        if ( !isset($aParam['change_type']) || $aParam['change_type'] < 1 ) $checkParam = false;
        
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
        $sSignature = $sSignature ."|". $aParam['phone'];
        $sSignature = $sSignature ."|". $aParam['request_type'];
        $sSignature = $sSignature ."|". $aParam['change_type'];
        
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
    
    public function checkLimitMsg($aParam)
    {
        $iNumberMsg = $this->otpTable->getNumberOfDay($aParam);
        if ( $iNumberMsg >= $this->_limit_msg ) {
            $aResult = array(
                'result' => 98,
                'message' => 'Số lần gửi OTP vượt quá giới hạn trong ngày',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function validateCard($aParam)
    {
        $aFilter = array(
            'company_id'    => $aParam['company_id'],
            'card_id'       => $aParam['object_id'],
        );
        $infoCard = $this->cardInfoTable->getDataV2($aFilter);
        
        if ( !isset($infoCard['id']) ) {
            $aResult = array(
                'result' => 10,
                'message' => 'Thẻ này không tồn tại trên hệ thống, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( empty($infoCard['mobile']) ) {
            $aResult = array(
                'result' => 17,
                'message' => 'Thẻ chưa được gán với SĐT',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        $this->aResultData['phone'] = $infoCard['mobile'];
    }
    
    protected function sendOtp($aDataOtp)
    {
        
        $aDataOtp['otp_code'] = mt_rand(1000, 9999);
        //$aDataOtp['otp_code'] = '0000';
        
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT5M');
        $oCurrentDateTime->add($interval);
        $aDataOtp['expired_at'] = $oCurrentDateTime->format('Y-m-d H:i:s');
        $iExpired = $oCurrentDateTime->getTimestamp();
        
        
        $id = $this->otpTable->add($aDataOtp);
        
        
        $aDataToken = array(
            'otp_id'        => $id,
            'expired_at'    => $iExpired
        );
        $sDataToken = json_encode($aDataToken);
        
        $oCommonManager = New CommonManager();
        $this->aResultData['token_otp'] = $oCommonManager->encryptOtp($sDataToken);
        
        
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
         
    }
    
    protected function writeFile($str)
    {
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Send OTP: ". $str ."\n";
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

