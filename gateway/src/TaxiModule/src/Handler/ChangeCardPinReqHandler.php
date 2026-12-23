<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Service\CommonManager;
use TaxiModule\Model\OtpTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function json_decode;
use function hash_hmac;

class ChangeCardPinReqHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $clientCardTable;
    private $otpTable;
    private $oMySyslogUdp;
    
    public function __construct(CompanyTable $companyTable, CardInfoTable $cardInfoTable, ClientCardTable $clientCardTable, OtpTable $otpTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->clientCardTable          = $clientCardTable;
        $this->otpTable                 = $otpTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.ChangeCardPinReqHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateClientCard($aRequestParam);
        
        $sSignatureToken = $aRequestParam['company_id'];
        $sSignatureToken = $sSignatureToken ."|". $aRequestParam['client_id'];
        $sSignatureToken = $sSignatureToken ."|". $aRequestParam['client_phone'];
        $sSignatureToken = $sSignatureToken ."|". $aRequestParam['card_id'];
        $aResultData['token'] = hash_hmac("sha256", $sSignatureToken, getenv('CARD_PIN_TOKEN_SECRET'));
        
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
        if ( isset($aParam['company_id']) && $aParam['company_id'] < 1 ) $checkParam = false;
        if ( isset($aParam['client_id']) && $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( isset($aParam['card_id']) && $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['card_token']) ) $checkParam = false;
        if ( isset($aParam['req_type']) && !in_array($aParam['req_type'], [1,2]) ) $checkParam = false;
        
        if ( $checkParam == false ) {
            $aResult = array(
                'result' => 100,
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
        $sSignature = $sSignature ."|". $aParam['client_phone'];
        $sSignature = $sSignature ."|". $aParam['card_id'];
        $sSignature = $sSignature ."|". $aParam['card_token'];
        $sSignature = $sSignature ."|". $aParam['req_type'];
        
        $sSignature = hash_hmac("sha256", $sSignature, $infoCompany['external_key']);
        
        //echo $sSignature ."<br>";
        //echo $infoCompany['external_key'] ."<br>";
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
    
    protected function validateClientCard($aParam)
    {
        $aFilter = array(
            'company_id'    => $aParam['company_id'],
            'client_phone'  => $aParam['client_phone'],
            'card_id'       => $aParam['card_id'],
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
        
        $infoClientCard = $this->clientCardTable->checkExist($aFilter);
        if ( !isset($infoCard['id']) ) {
            $aResult = array(
                'result' => 18,
                'message' => 'Thẻ chưa được gán với tài khoản',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        
        if ( $aParam['req_type'] == 1 ) { // Check old pin
            
            $oBcrypt = new \Laminas\Crypt\Password\Bcrypt();
            $bOldPassword = $oBcrypt->verify($aParam['old_card_pin'], $infoCard['card_pin']);
            
            if ( !$bOldPassword ) {
                $aResult = array(
                    'result' => 19,
                    'message' => 'Mã PIN cũ không đúng',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
            
        }
        elseif ( $aParam['req_type'] == 2 ) { // Check OTP
            $this->checkOtp($aParam);
        }
    }
    
    protected function checkOtp($aParam)
    {
        $oCommonManager = New CommonManager();
        $sTokenOtp = $oCommonManager->decryptOtp($aParam['token_otp']);
        
        $aTokenOtp = json_decode($sTokenOtp, true);
        $iOtpId = isset($aTokenOtp['otp_id']) ? (int)$aTokenOtp['otp_id'] : 0;
        
        $infoToken = $this->otpTable->getData($iOtpId);
        
        if ( !isset($infoToken['otp_code'])  ) {
            $aResult = array(
                'result' => 15,
                'message' => 'OTP không đúng',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( $infoToken['otp_code'] != $aParam['data_otp'] ) {
            $aResult = array(
                'result' => 15,
                'message' => 'OTP không đúng',
                'data' => []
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
            $str = date('Ymd H:i:s') ." Change card PIN Request: ". $str ."\n";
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

