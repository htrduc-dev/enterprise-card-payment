<?php
namespace App\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use App\Model\SettlementTable;

use function json_encode;
use function hash_hmac;

class ApplySettlementHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $settlementTable;
    
    private $accessKey      = 'PARTNER01';
    private $privateKey     = 'change-me'; // load from secure config in production
    
    
    public function __construct(CompanyTable $companyTable, SettlementTable $settlementTable)
    {
        $this->companyTable             = $companyTable;
        $this->settlementTable          = $settlementTable;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        $aFilter = array(
            'company_id'    => 2,
            'settlement_id' => $aRequestParam['settlement_id'],
        );
        $infoData = $this->settlementTable->apply($aFilter);
        
        if ( isset($infoData['settlement_id']) && $infoData['settlement_id'] > 0 ) {
            $aResult = array(
                'result'    => 0,
                'message'   => '',
                'data'      => $infoData
            );
        }
        else {
            $aResult = array(
                'result'    => 122,
                'message'   => 'Không tìm thấy dữ liệu settlement',
                'data'      => []
            );
        }
        
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( empty($aParam['access_code']) )    $checkParam = false;
        if ( !isset($aParam['settlement_id']) || (int)$aParam['settlement_id'] < 1 )     $checkParam = false;
        if ( empty($aParam['signature']) )      $checkParam = false;
        
        if ( $checkParam == false ) {
            $aResult = array(
                'result' => 100 ,
                'message' => 'Thông tin không hợp lệ, vui lòng kiểm tra lại',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        if ( $aParam['access_code'] != $this->accessKey ) {
            $aResult = array(
                'result' => 120 ,
                'message' => 'Mã truy cập không đúng',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function checkSignature($aParam)
    {
        $sSignature = $aParam['access_code'];
        $sSignature = $sSignature ."|". $aParam['settlement_id'];
        
        $sSignature = hash_hmac("sha256", $sSignature, $this->privateKey);
        
        if ( $aParam['signature'] != $sSignature ) {
            $aResult = array(
                'result' => 99,
                'message' => 'Signature không đúng',
            );
            echo json_encode($aResult);
            exit();
        }
    }
   
}

