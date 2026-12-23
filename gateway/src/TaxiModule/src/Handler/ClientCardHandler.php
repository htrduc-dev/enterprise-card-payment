<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CompanyTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function hash_hmac;

class ClientCardHandler implements RequestHandlerInterface
{
    private $clientCardTable;
    private $companyTable;
    private $oMySyslogUdp;
    
    public function __construct(ClientCardTable $clientCardTable, CompanyTable $companyTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->clientCardTable          = $clientCardTable;
        $this->companyTable             = $companyTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.ClientCardHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => $this->processResponseData($aRequestParam)
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        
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
    
    protected function processResponseData($aParam)
    {
        $aClientCard = $this->clientCardTable->getList($aParam);
        
        $aResult = array();
        foreach ($aClientCard as $aCard) {
            $sCardType = 'Thẻ trả sau';
            if ( $aCard['card_type'] == 1 ) $sCardType = 'Thẻ trả trước';
            
            $iLimit = abs($aCard['card_limit']) - abs($aCard['balance']);
            
            $iStatusCode        = 1;
            $sStatusLabel       = 'Normal';
            if ( $aCard['pin_status'] == 0 ) {
                $iStatusCode    = 2; 
                $sStatusLabel   = 'Yêu cầu tạo PIN';
            }
            elseif ( $aCard['is_expiry'] == 1 ) {
                $iStatusCode    = 3;
                $sStatusLabel   = 'Thẻ hết hạn';
            }
            elseif ( $aCard['unblock_status'] == 0 ) {
                $iStatusCode    = 4;
                $sStatusLabel   = 'Thẻ đang khóa';
            }
            elseif ( $aCard['unblock_status'] == 2 ) {
                $iStatusCode    = 5;
                $sStatusLabel   = 'Closed';
            }
            
            $aResult[] = array(
                'card_id'               => $aCard['card_id'],
                'card_name'             => $aCard['card_name'],
                'card_number'           => $aCard['card_number'],
                'card_token'            => $aCard['card_token'],
                'card_limit'            => $aCard['card_limit'],
                'debt'                  => abs($aCard['balance']),
                'card_type'             => $aCard['card_type'],
                'issued_date'           => $aCard['issued_date'],
                'expiry_date'           => $aCard['expiry_date'],
                'card_type_label'       => $sCardType,
                'amount_available'      => $aCard['amount_available'],
                'company_name'          => mb_strtoupper($aCard['company_name'], 'UTF-8'),
                'status_code'           => $iStatusCode,
                'status_label'          => $sStatusLabel,
            );
            
        }
        
        return $aResult;
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Client Card: ". $str ."\n";
        }
        
        if ( !is_dir($sPath) ) {
            mkdir($sPath, 0777, true);
        }
        
        $sFile = $sPath .'/client-card-'. date('Ymd') .'.txt';
        
        $myfile = fopen($sFile, "a+") or die("Unable to open file!");
        
        fwrite($myfile, $str);
        fclose($myfile);
    }
}

