<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\OtpTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\PartnerStaffTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function date;

class TokenOtpHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $otpTable;
    private $clientCardTable;
    private $partnerStaffTable;
    private $oMySyslogUdp;
    
    protected $infoCard;
    
    public function __construct(
        CompanyTable $companyTable, 
        CardInfoTable $cardInfoTable, 
        OtpTable $otpTable, 
        ClientCardTable $clientCardTable, 
        PartnerStaffTable $partnerStaffTable, 
        MySyslogUdp $oMySyslogUdp
    ) {
        $this->companyTable             = $companyTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->otpTable                 = $otpTable;
        $this->clientCardTable          = $clientCardTable;
        $this->partnerStaffTable        = $partnerStaffTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.TokenOtpHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->processOtp($aRequestParam);
        $this->addCustomer($aRequestParam);
        
        $aResultData = [
            'card_id' => $this->infoCard['id'],
            'card_number' => $this->infoCard['card_number'],
            'card_name' => $this->infoCard['card_name'],
            'card_token' => $this->infoCard['card_token'],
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
        if ( !isset($aParam['data_id']) || $aParam['data_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( empty($aParam['client_name']) ) $checkParam = false;
        if ( empty($aParam['data_otp']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['data_id'];
        $sSignature = $sSignature ."|". $aParam['data_otp'];
        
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
    
    protected function processOtp($aParam)
    {
        $infoOtp = $this->otpTable->getData($aParam['data_id']);
        if ( !isset($infoOtp['id']) ) {
            $aResult = array(
                'result' => 14,
                'message' => 'Dữ liệu OTP không tồn tại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( $infoOtp['status'] == 1 ) {
            $aResult = array(
                'result' => 25,
                'message' => 'Mã OTP đã sử dụng',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        else {
            $iCurrent = time();
            $oExpiredDateTime = new \Datetime($infoOtp['expired_at']);
            $iExpired = $oExpiredDateTime->getTimestamp();
            if ( $iCurrent > $iExpired ) {
                $aResult = array(
                    'result' => 27,
                    'message' => 'Mã OTP đã hết hiệu lực',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
            
            if ( $infoOtp['frequency'] > 3 ) {
                $aResult = array(
                    'result' => 26,
                    'message' => 'Mã OTP đã gọi nhiều hơn 3 lần',
                    'data' => []
                );
                echo json_encode($aResult);
                exit();
            }
            else {
                $iFrequency = (int)$infoOtp['frequency'] + 1;
                $this->otpTable->update($infoOtp['id'], ['frequency' => $iFrequency]);
            }
        }
        
        if ( $aParam['data_otp'] != $infoOtp['otp_code'] ) {
            $aResult = array(
                'result' => 15,
                'message' => 'OTP không đúng',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        else { // Cập nhật mã OTP hợp lệ
            $this->otpTable->update($infoOtp['id'], ['status' => 1]);
        }
        
        $infoCard = $this->cardInfoTable->getData($infoOtp['card_id']);
        
        if ( !isset($infoCard['id']) ) {
            $aResult = array(
                'result' => 10,
                'message' => 'Thẻ này không tồn tại trên hệ thống, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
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
        
        
        $this->infoCard = $infoCard;
    }
    
    protected function addCustomer($aParam)
    {
        $aData = array(
            'company_id'        => $aParam['company_id'],
            'province_id'       => $this->infoCard['province_id'],
            'client_id'         => $aParam['client_id'],
            'client_name'       => $aParam['client_name'],
            'client_phone'      => $aParam['client_phone'],
            'card_id'           => $this->infoCard['id'],
            'card_number'       => $this->infoCard['card_number'],
            'card_name'         => $this->infoCard['card_name'],
            'card_token'        => $this->infoCard['card_token'],
            'card_partner_id'   => $this->infoCard['card_partner_id'],
            'card_mobile'       => $this->infoCard['mobile'],
            'pin_status'        => 0,
            'department_id'     => 0,
            'staff_id'          => 0,
        );
        
        
        $aFilterPartnerStaff = array(
            'company_id'        => $aData['company_id'],
            'card_partner_id'   => $aData['card_partner_id'],
            'card_mobile'       => $aData['card_mobile'],
        );
        $infoPartnerStaff = $this->partnerStaffTable->getDataV2($aFilterPartnerStaff);
        if ( isset($infoPartnerStaff['id']) ) {
            $aData['department_id']     = $infoPartnerStaff['department_id'];
            $aData['staff_id']          = $infoPartnerStaff['id'];
        }
        
        
        $aFilterClient = array(
            'client_phone'  => $aParam['client_phone'],
            'company_id'    => $aParam['company_id'],
            'card_id'       => $this->infoCard['id'],
        );
        $infoClientCard = $this->clientCardTable->checkExist($aFilterClient);
        
        if ( !isset($infoClientCard['id']) ) {
            $this->clientCardTable->add($aData);
        }


        if ( $this->infoCard['card_type'] == 1 ) {
            if ( empty($this->infoCard['mobile']) ) {
                $aDataCardInfo = array(
                    'mobile' => $aParam['client_phone'],
                );
                $this->cardInfoTable->update($this->infoCard['id'], $aDataCardInfo);
            }
        }

    }
    
    protected function writeFile($str)
    {
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Token OTP: ". $str ."\n";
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

