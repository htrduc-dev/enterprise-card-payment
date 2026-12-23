<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Service\CardManager;
use App\MyLog\MySyslogUdp;

use function json_encode;

class TokenPinHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardInfoTable;
    private $clientCardTable;
    private $oMySyslogUdp;
    
    protected $infoCard;
    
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
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.TokenPinHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->updateData($aRequestParam);
        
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
        if ( !isset($aParam['card_id']) || $aParam['card_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( empty($aParam['client_name']) ) $checkParam = false;
        if ( empty($aParam['card_pin']) ) $checkParam = false;
        if ( empty($aParam['signature']) ) $checkParam = false;
        
        if ( $checkParam == false ) {
            $aResult = array(
                'result' => 100,
                'message' => 'Thông tin không hợp lệ, vui lòng kiểm tra lại',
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
    }
    
    protected function checkSignature($aParam)
    {
        $infoCompany = $this->companyTable->getData($aParam['company_id']);
        
        $sSignature = $aParam['company_id'];
        $sSignature = $sSignature ."|". $aParam['client_id'];
        $sSignature = $sSignature ."|". $aParam['client_name'];
        $sSignature = $sSignature ."|". $aParam['client_phone'];
        $sSignature = $sSignature ."|". $aParam['card_id'];
        $sSignature = $sSignature ."|". $aParam['card_pin'];
        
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
    
    protected function updateData($aParam)
    {
        $aFilterClient = array(
            'client_phone'  => $aParam['client_phone'],
            'company_id'    => $aParam['company_id'],
            'card_id'       => $aParam['card_id'],
        );
        $infoClientCard = $this->clientCardTable->checkExist($aFilterClient);
        
        if ( isset($infoClientCard['pin_status']) && $infoClientCard['pin_status'] == 0 ) {
            $this->clientCardTable->update($infoClientCard['id'], ['pin_status' => 1]);
            
            $oCardManager = new CardManager();
            $sCardPinHash = $oCardManager->createPin($aParam['card_pin']);
            
            
            $this->infoCard = $this->cardInfoTable->getData($aParam['card_id']);
            if  ( isset($this->infoCard['id']) ) {
                if ( $this->infoCard['active_status'] == 0 ) {
                    $aDataUpdate['active_status'] = 1;
                }
                $aDataUpdate['card_pin'] = $sCardPinHash;
                $this->cardInfoTable->update($infoClientCard['card_id'], $aDataUpdate);
            }
            
        }
    }
    
    protected function writeFile($str)
    {
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Ioken pin: ". $str ."\n";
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

