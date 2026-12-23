<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardPayTransTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function hash_hmac;

class QueryTransHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardPayTransTable;
    private $oMySyslogUdp;
    
    protected $aResultData;
    
    public function __construct(CompanyTable $companyTable, CardPayTransTable $cardPayTransTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.QueryTransHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        $aFilter = array(
            'data_id'               => $aRequestParam['trans_id'],
            'driver_company_id'     => $aRequestParam['company_id'],
        );
        $infoTrans = $this->cardPayTransTable->getDataV2($aFilter);
        
        if ( isset($infoTrans['id']) ) {
            $aResultData = array(
                'trans_id'      => $infoTrans['id'],
                'request_id'    => $infoTrans['trans_id'],
                'amount'        => $infoTrans['paid_amount'],
                'card_name'     => $infoTrans['card_name'],
                'status'        => $infoTrans['status'],
                'message'       => '',
            );
            
            if ( $infoTrans['status'] == 0 ) {
                $aResultData['message'] = 'Giao dịch khởi tạo';
            }
            elseif ($infoTrans['status'] == 1 ) {
                $aResultData['message'] = 'Giao dịch thành công';
            }
            elseif ($infoTrans['status'] == 3 ) {
                $aResultData['message'] = 'Giao dịch thất bại';
            }
            
            $aResult = array(
                'result' => 0,
                'message' => 'Thành công',
                'data' => $aResultData
            );
        }
        else {
            $aResult = array(
                'result' => 24,
                'message' => 'Giao dịch không tồn tại',
                'data' => []
            );
        }
        
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( !isset($aParam['company_id']) && $aParam['company_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['trans_id']) && $aParam['trans_id'] < 1 ) $checkParam = false;
        if ( !isset($aParam['request_id']) && $aParam['request_id'] < 1 ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['trans_id'];
        $sSignature = $sSignature ."|". $aParam['request_id'];
        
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
    
    
    
}

