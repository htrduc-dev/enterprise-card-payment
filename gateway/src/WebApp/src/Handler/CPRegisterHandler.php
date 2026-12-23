<?php
namespace WebApp\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use WebApp\Model\CPRegInfTable;

use function json_encode;

class CPRegisterHandler implements RequestHandlerInterface
{
    private $cpRegInfTable;
    private $key = 'change-me';
    protected $aResultData;
    
    public function __construct(CPRegInfTable $cpRegInfTable)
    {
        $this->cpRegInfTable            = $cpRegInfTable;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        $this->writeFile(json_encode($aRequestParam));
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->checkExist($aRequestParam);
        
        $iProvinceId = isset($aRequestParam['province_id']) ? (int)$aRequestParam['province_id'] : 0;
        
        $aData = array(
            'company_id'        => 2,
            'province_id'       => $iProvinceId,
            'name'              => $aRequestParam['name'],
            'tax_code'          => $aRequestParam['tax_code'],
            'phone'             => $aRequestParam['phone'],
            'email'             => $aRequestParam['email'],
            'referral_code'     => $aRequestParam['referral_code'],
            'agency_id'         => 0
        );
        
        
        $aFilter = array(
            'company_id'        => 2,
            'province_id'       => $iProvinceId,
            'type'              => 1,
        );
        $infoAgency = $this->cpRegInfTable->getSaleStaff($aFilter);
        if ( isset($infoAgency['id']) ) {
            $aData['agency_id'] = $infoAgency['id'];
        }
        
        $this->cpRegInfTable->add($aData);
        
        
        $aResult = array(
            'result'    => 0,
            'message'   => 'Thành công',
            'data'      => []
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( empty($aParam['name']) ) $checkParam = false;
        if ( !isset($aParam['province_id']) ||  (int)$aParam['province_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['phone']) ) $checkParam = false;
        if ( empty($aParam['email']) ) $checkParam = false;
        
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
        
        $sSignature = $aParam['name'];
        $sSignature = $sSignature ."|". $aParam['province_id'];
        $sSignature = $sSignature ."|". $aParam['tax_code'];
        $sSignature = $sSignature ."|". $aParam['phone'];
        $sSignature = $sSignature ."|". $aParam['email'];
        $sSignature = $sSignature ."|". $aParam['referral_code'];
        
        
        $sSignature = hash_hmac("sha256", $sSignature, md5($this->key));
        
        //echo "Key: e85057bdb1e0f62e590861308843d843";
        //echo "Signature: ". $sSignature ."<br>";
        
        if ( $aParam['signature'] != $sSignature ) {
            $aResult = array(
                'result' => 99,
                'message' => 'Signature không đúng',
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function checkExist($aParam)
    {
        $iResult = 0;
        if ( !empty($aParam['tax_code']) ) {
            $aFilterReg = array(
                'company_id'    => 2,
                'tax_code'      => $aParam['tax_code'],
                'phone'         => $aParam['phone'],
                'email'         => $aParam['email']
            );
            $infoData = $this->cpRegInfTable->checkDataReg($aFilterReg);
            if ( isset($infoData['id']) ) {
                $this->aResultData['validator']['reg'] = 'Thông tin đăng ký đã tồn tại trên hệ thống.';
                $aResult = array(
                    'result' => 2,
                    'message' => 'Error',
                    'data' => $this->aResultData
                );
                echo json_encode($aResult);
                exit();
            }
        }
        
        
        if ( !empty($aParam['tax_code']) ) {
            $aFilterTaxCode = array(
                'company_id'    => 2,
                'tax_code'      => $aParam['tax_code']
            );
            $infoData = $this->cpRegInfTable->checkDataCardPartner($aFilterTaxCode);
            if ( isset($infoData['id']) ) {
                $iResult = 1;
                $this->aResultData['validator']['tax_code'] = 'Mã số thuế đã tồn tại.';
            }
        }
        
        if ( !empty($aParam['phone']) ) {
            $aFilterPhone = array(
                'company_id'    => 2,
                'phone'         => $aParam['phone']
            );
            $infoData = $this->cpRegInfTable->checkDataCardPartner($aFilterPhone);
            if ( isset($infoData['id']) ) {
                $iResult = 1;
                $this->aResultData['validator']['phone'] = 'Sô điện thoại đã tồn tại.';
            }
        }
        
        if ( !empty($aParam['email']) ) {
            $aFilterEmail = array(
                'company_id'    => 2,
                'email'         => $aParam['email']
            );
            $infoData = $this->cpRegInfTable->checkDataCardPartner($aFilterEmail);
            if ( isset($infoData['id']) ) {
                $iResult = 1;
                $this->aResultData['validator']['email'] = 'Email đã tồn tại.';
            }
        }
        
        
        if ( $iResult != 0 ) {
            $aResult = array(
                'result' => $iResult,
                'message' => 'Error',
                'data' => $this->aResultData
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Card Partner Register : ". $str ."\n";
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

