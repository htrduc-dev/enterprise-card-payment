<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Service\CardManager;

use function json_encode;
use function hash_hmac;
use function strlen;
use App\MyLog\MySyslogUdp;


class ChangeCardPinFinHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $clientCardTable;
    private $oMySyslogUdp;
    
    public function __construct(CompanyTable $companyTable, CardInfoTable $cardInfoTable, ClientCardTable $clientCardTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->clientCardTable          = $clientCardTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.ChangeCardPinFinHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateClientCard($aRequestParam);
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => []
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
        if ( empty($aParam['card_pin']) ) $checkParam = false;
        if ( empty($aParam['token']) ) $checkParam = false;
        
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
        $sSignature = $sSignature ."|". $aParam['card_pin'];
        $sSignature = $sSignature ."|". $aParam['token'];
        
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
        
        
        
        $str = $aParam['company_id'];
        $str = $str ."|". $aParam['client_id'];
        $str = $str ."|". $aParam['client_phone'];
        $str = $str ."|". $aParam['card_id'];
        $sToken = hash_hmac("sha256", $str, getenv('CARD_PIN_TOKEN_SECRET'));
        
        if ( $aParam['token'] != $sToken ) {
            $aResult = array(
                'result' => 99,
                'message' => 'Token đổi PIN không đúng',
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
        
        
        $sCardPin   = trim($aParam['card_pin']);
        $iLenPin    = strlen($sCardPin);
        if ( $iLenPin != 6 ) {
            $aResult = array(
                'result' => 16,
                'message' => 'Max PIN phải 6 số',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        $oCardManager = new CardManager();
        $sCardPinHash = $oCardManager->createPin($aParam['card_pin']);
        $this->cardInfoTable->update($infoClientCard['card_id'], ['card_pin' => $sCardPinHash]);
    }
    
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Change card PIN Finish: ". $str ."\n";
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

