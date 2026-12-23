<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CardInfoTable;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Service\CardManager;
use Laminas\Crypt\Password\Bcrypt;
use TaxiModule\Model\PartnerStaffTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function date;

class TokenizationHander implements RequestHandlerInterface
{
    private $clientCardTable;
    private $cardInfoTable;
    private $companyTable;
    private $partnerStaffTable;
    private $oMySyslogUdp;
    
    protected $infoCard;
    protected $infoPartnerStaff;
    
    public function __construct(
        ClientCardTable $clientCardTable, 
        CardInfoTable $cardInfoTable, 
        CompanyTable $companyTable, 
        PartnerStaffTable $partnerStaffTable, 
        MySyslogUdp $oMySyslogUdp
    ) {
        $this->clientCardTable          = $clientCardTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->companyTable             = $companyTable;
        $this->partnerStaffTable        = $partnerStaffTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.TokenizationHander');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateCard($aRequestParam);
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
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( empty($aParam['card_number']) ) $checkParam = false;
        if ( empty($aParam['client_name']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['card_pin'];
        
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
        
        
        $aFilterPartnerStaff = array(
            'company_id'        => $aParam['company_id'],
            'card_partner_id'   => $infoCard['card_partner_id'],
            'client_phone'      => $aParam['client_phone'],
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
            'department_id'     => 0,
            'staff_id'          => 0,
        );
        
        
        if ( isset($this->infoPartnerStaff['id']) ) {
            $aData['department_id']     = $this->infoPartnerStaff['department_id'];
            $aData['staff_id']          = $this->infoPartnerStaff['id'];
        }
        
        
        $aFilterClient = array(
            'client_phone'  => $aParam['client_phone'],
            'company_id'    => $aParam['company_id'],
            'card_id'       => $this->infoCard['id'],
        );
        $infoClientCard = $this->clientCardTable->checkExist($aFilterClient);
        if ( isset($infoClientCard['id']) ) {
            $aDataUpdate = array(
                'modified_at' => date('Y-m-d H:i:s'),
                'is_deleted' => 0
            );
            if ( isset($this->infoPartnerStaff['id']) ) {
                $aDataUpdate['department_id']     = $this->infoPartnerStaff['department_id'];
                $aDataUpdate['staff_id']          = $this->infoPartnerStaff['id'];
            }
            
            $this->clientCardTable->update($infoClientCard['id'], $aDataUpdate);
        }
        else {
            $this->clientCardTable->add($aData);            
        }
        
        if ( $this->infoCard['active_status'] == 0 ) {
            $aDataCardInfo = array(
                'active_status' => 1,
            );
            if ( $this->infoCard['card_type'] == 1 ) {
                if ( empty($this->infoCard['mobile']) ) {
                    $aDataCardInfo['mobile'] = $aParam['client_phone'];
                }
            }
            $this->cardInfoTable->update($this->infoCard['id'], $aDataCardInfo);
        }
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Tokenization: ". $str ."\n";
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

