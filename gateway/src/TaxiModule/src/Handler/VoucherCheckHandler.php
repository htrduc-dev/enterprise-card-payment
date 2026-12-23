<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\VoucherTable;
use TaxiModule\Model\VoucherCheckTable;
use TaxiModule\Service\VoucherManager;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function hash_hmac;

class VoucherCheckHandler implements RequestHandlerInterface
{
    
    private $companyTable;
    private $voucherTable;
    private $voucherCheckTable;
    private $oMySyslogUdp;
    
    protected $infoVoucher;
    
    public function __construct(CompanyTable $companyTable, VoucherTable $voucherTable, VoucherCheckTable $voucherCheckTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->voucherTable             = $voucherTable;
        $this->voucherCheckTable        = $voucherCheckTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.VoucherCheckHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateVoucher($aRequestParam);
        
        
        $aDataCheck = array(
            'company_id' => (int)$aRequestParam['company_id'],
            'province_id' => (int)$aRequestParam['province_id'],
            'voucher_id' => $this->infoVoucher['id'],
            'card_token' => $aRequestParam['voucher_token'],
            'trans_id' => (int)$aRequestParam['request_id'],
            'driver_id' => isset($aRequestParam['driver_id']) ? (int)$aRequestParam['driver_id'] : 0,
            'client_id' => isset($aRequestParam['client_id']) ? (int)$aRequestParam['client_id'] : 0,
        );
        
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT10M');
        $oCurrentDateTime->add($interval);
        $aDataCheck['expired_at'] = $oCurrentDateTime->format('Y-m-d H:i:s');
        
        $this->voucherCheckTable->add($aDataCheck);
        
        $oDriverManager = new VoucherManager();
        $sVoucherNumber = $oDriverManager->decrypt($this->infoVoucher['card_token']);
        $aResultData = array(
            'voucher_id'        => $this->infoVoucher['id'],
            'voucher_token'     => $this->infoVoucher['card_token'],
            'voucher_money'     => $this->infoVoucher['balance'],
            'expiry_date'       => $this->infoVoucher['end_date'],
            'voucher_number'    => $sVoucherNumber,
        );
        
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
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['province_id'] < 1 ) $checkParam = false;
        if ( $aParam['driver_id'] < 1 ) $checkParam = false;
        if ( $aParam['request_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['voucher_token']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['voucher_token'];
        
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
    
    protected function validateVoucher($aParam)
    {
        $infoData = $this->voucherTable->getDataByToken($aParam['voucher_token']);
        
        if ( !isset($infoData['id']) ) {
            $aResult = array(
                'result' => 50,
                'message' => 'Voucher không tồn tại trên hệ thống, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        
        $aFilter = array(
            'company_id'        => $aParam['company_id'],
            'request_id'        => $aParam['request_id'],
            'voucher_id'        => $infoData['id'],
        );
        $infoValidData = $this->voucherCheckTable->validateCheck($aFilter);
        if ( $infoValidData['result'] != 0 ) {
            $aResult = array(
                'result' => $infoValidData['result'],
                'message' => $infoValidData['message'],
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        $this->infoVoucher = $infoData;
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Voucher check : ". $str ."\n";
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

