<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardInfoTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function hash_hmac;

class CheckCardHandler implements RequestHandlerInterface
{
    
    private $companyTable;
    private $cardInfoTable;
    private $oMySyslogUdp;
    
    protected $infoCard;
    
    public function __construct(CompanyTable $companyTable, CardInfoTable $cardInfoTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->cardInfoTable            = $cardInfoTable;
        $this->companyTable             = $companyTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.CheckCardHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateCard($aRequestParam);
        
        $aResult = array(
            'result' => 0,
            'message' => '',
            'data' => []
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['amount'] < 1 ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['card_token'];
        $sSignature = $sSignature ."|". $aParam['amount'];   
        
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
    
    protected function validateCard($aParam)
    {
        $infoCard = $this->cardInfoTable->getDataByToken($aParam['card_token']);
        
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
            'card_id'       => $infoCard['id'],
            'amount'        => $aParam['amount'],
        );
        $infoValidData = $this->cardInfoTable->validatePayment($aFilter);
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
}

