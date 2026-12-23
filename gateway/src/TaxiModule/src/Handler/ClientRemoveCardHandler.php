<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\ClientCardTable;

use function json_encode;
use function hash_hmac;
use function date;
use App\MyLog\MySyslogUdp;

class ClientRemoveCardHandler implements RequestHandlerInterface
{
    
    private $companyTable;
    private $clientCardTable;
    private $oMySyslogUdp;
    
    public function __construct(CompanyTable $companyTable, ClientCardTable $clientCardTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->clientCardTable          = $clientCardTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.ClientRemoveCardHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
       
        $infoClientCard = $this->clientCardTable->checkExist($aRequestParam);
        if ( isset($infoClientCard['id']) ) {           
            $aDataUpdate = array(
                'modified_at' => date('Y-m-d H:i:s'),
                'is_deleted' => 1
            );
            $this->clientCardTable->update($infoClientCard['id'], $aDataUpdate);
            
            $aResult = array(
                'result' => 0,
                'message' => 'Thành công',
                'data' => []
            );
        }
        else {
            $aResult = array(
                'result' => 8,
                'message' => 'Thông tin khách hàng không chính xác',
                'data' => []
            );
        }
        
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( !isset($aParam['company_id']) || $aParam['company_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['client_id']) || $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( !isset($aParam['card_id']) || $aParam['card_id'] < 1 ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['client_id'];
        $sSignature = $sSignature ."|". $aParam['client_phone'];
        $sSignature = $sSignature ."|". $aParam['card_id'];
        $sSignature = $sSignature ."|". $aParam['card_token'];
        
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
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ."Client Remove Card: ". $str ."\n";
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

