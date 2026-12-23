<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\ClientCardTable;
use TaxiModule\Model\CardInfoTable;

use function json_encode;
use function hash_hmac;
use App\MyLog\MySyslogUdp;

class InfoCardHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $clientCardTable;
    private $cardInfoTable;
    private $oMySyslogUdp;
    
    protected $aResultData;
    
    public function __construct(CompanyTable $companyTable, ClientCardTable $clientCardTable, CardInfoTable $cardInfoTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->clientCardTable          = $clientCardTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.InfoCardHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        $aFilter = array(
            'company_id'        => $aRequestParam['company_id'],
            'client_phone'      => $aRequestParam['client_phone'],
            'client_id'         => $aRequestParam['client_id'],
            'card_id'           => $aRequestParam['card_id'],
        );
        $infoClientCard = $this->clientCardTable->getDataV3($aFilter);
        if ( !isset($infoClientCard['id']) ) {
            $aResult = array(
                'result' => 1000,
                'message' => 'Dữ liệu không tìm thấy',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        $infoCard = $this->cardInfoTable->getDataV3($aFilter);
        
        $iHanmucKhadungThang = abs($infoCard['card_limit']) - abs($infoCard['balance']);
        
        $sCardType = 'Thẻ trả sau';
        if ( $infoCard['card_type'] == 1 ) $sCardType = 'Thẻ trả trước';
        
        $iStatusCode        = 1;
        $sStatusLabel       = 'Normal';
        if ( $infoCard['pin_status'] == 0 ) {
            $iStatusCode    = 2;
            $sStatusLabel   = 'Yêu cầu tạo PIN';
        }
        elseif ( $infoCard['is_expiry'] == 1 ) {
            $iStatusCode    = 3;
            $sStatusLabel   = 'Thẻ hết hạn';
        }
        elseif ( $infoCard['unblock_status'] == 0 ) {
            $iStatusCode    = 4;
            $sStatusLabel   = 'Thẻ đang khóa';
        }
        elseif ( $infoCard['unblock_status'] == 2 ) {
            $iStatusCode    = 5;
            $sStatusLabel   = 'Closed';
        }
        
        $this->aResultData = array(
            'card_id'                   => $infoCard['id'],
            'card_name'                 => $infoCard['card_name'],
            'card_number'               => $infoCard['card_number'],
            'card_token'                => $infoCard['card_token'],
            'card_phone'                => $infoCard['mobile'],
            'card_type'                 => $infoCard['card_type'],
            'issued_date'               => $infoCard['issued_date'],
            'expiry_date'               => $infoCard['expiry_date'],
            'hanmuc_ngay'               => $infoCard['card_limit_day'],
            'hanmuc_thang'              => $infoCard['card_limit'],
            'hanmuc_khadung_ngay'       => $infoCard['hanmuc_khadung_ngay'],
            'hanmuc_khadung_thang'      => $iHanmucKhadungThang,
            'card_type_label'           => $sCardType,
            'company_name'              => mb_strtoupper($infoCard['company_name'], 'UTF-8'),
            'status_code'               => $iStatusCode,
            'status_label'              => $sStatusLabel,
        );
        
        $aResult = array(
            'result'    => 0,
            'message'   => 'Thành công',
            'data'      => $this->aResultData
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
        if ( $aParam['card_id'] < 1 ) $checkParam = false;
        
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
            $str = date('Ymd H:i:s') ." Info Card : ". $str ."\n";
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

