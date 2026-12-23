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
use SynModule\Model\DriverTable;


class CheckSettlementHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $settlementTable;
    private $driverTable;
    
    private $accessKey      = 'PARTNER01';
    private $privateKey     = 'change-me'; // load from secure config in production
    
    protected $infoCard;
    
    public function __construct(CompanyTable $companyTable, SettlementTable $settlementTable, DriverTable $driverTable)
    {
        $this->companyTable             = $companyTable;
        $this->settlementTable          = $settlementTable;
        $this->driverTable              = $driverTable;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        
        $aFilter = array(
            'company_id'    => 2,
            'staff_code'    => $aRequestParam['staff_code'],
            'staff_name'    => $aRequestParam['staff_name'],
            'settle_code'   => $aRequestParam['settle_code'],
            'settle_type'   => 1,
        );
        $infoData = $this->settlementTable->check($aFilter);
        
        if ( isset($infoData['driver_id']) && $infoData['driver_id'] > 0 ) {
            
            $aResultData = array(
                'driver_id'         => $infoData['driver_id'],
                'driver_code'       => $infoData['driver_code'],
                'settlement_id'     => $infoData['settlement_id'],
            );
            $aResultData['lines'] = [
                [
                    'channel'           => 'mcc-token',
                    'name'              => 'mcc-token',
                    'total_trans'       => (int)$infoData['total_trans'],
                    'total_amount'      => (int)$infoData['total_amount'],
                ]   
            ];
            
            $aResult = array(
                'result'    => 0,
                'message'   => '',
                'data'      => $aResultData
            );
        }
        else {
            
            $aResult = array(
                'result'    => 121,
                'message'   => 'Mã lái xe không tồn tại',
                'data'      => []
            );
            
            $this->updateDriver($aRequestParam['settle_code']);
            
        }
        
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( empty($aParam['access_code']) )    $checkParam = false;
        if ( empty($aParam['staff_code']) )     $checkParam = false;
        if ( empty($aParam['staff_name']) )     $checkParam = false;
        if ( empty($aParam['settle_code']) )    $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['staff_code'];
        $sSignature = $sSignature ."|". $aParam['staff_name'];
        $sSignature = $sSignature ."|". $aParam['settle_code'];
        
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
    
    protected function updateDriver($sDriverCode)
    {
        $infoDriver = [];
        if ( !empty($sDriverCode) ) {
            $aData = [
                'company_id'    => 2,
                //'province_id'   => 2,
                'driver_code'   => $sDriverCode
            ];
            
            $oClient = new  \Laminas\Http\Client();
            $oClient->setOptions(array(
                'sslverifypeer' => false
            ));
            
            $sUrl = getenv('TAXI_API_BASE_URL') . '/vv4/internal/driver/info';
            $oClient->setUri($sUrl);
            $oClient->setMethod('POST');
            $oClient->setParameterPost($aData);
            
            
            $oResponse = $oClient->send();
            $sResultResponse = $oResponse->getBody();
            if ( !empty($sResultResponse) ) {
                $aResult = json_decode($sResultResponse, true);
                if ( isset($aResult['error']) && $aResult['error'] == 0 ) {
                    $aDataDriver = $aResult['data'][0];
                    
                    if ( isset($aDataDriver['driver_id']) && $aDataDriver['driver_id'] > 0 ) {
                        $aData = [];
                        $aData['phone']             = isset($aDataDriver['phone'])           ? trim($aDataDriver['phone'])        : '';
                        $aData['taxi_id']           = isset($aDataDriver['taxi_id'])         ? (int)$aDataDriver['taxi_id']       : null;
                        $aData['driver_id_mlo']     = isset($aDataDriver['driver_id'])       ? (int)$aDataDriver['driver_id']     : null;
                        $aData['fullname']          = isset($aDataDriver['fullname'])        ? trim($aDataDriver['fullname'])     : '';
                        $aData['driver_code']       = isset($aDataDriver['driver_code'])     ? trim($aDataDriver['driver_code'])  : '';
                        $aData['driver_type']       = isset($aDataDriver['driver_type'])     ? (int)$aDataDriver['driver_type']   : 1;
                        $aData['company_id']        = isset($aDataDriver['company_id'])      ? (int)$aDataDriver['company_id']    : 0;
                        $aData['province_id']       = isset($aDataDriver['province_id'])     ? (int)$aDataDriver['province_id']   : 0;
                        $aData['status']            = isset($aDataDriver['status'])          ? (int)$aDataDriver['status']        : 0;
                        $aData['team_id']           = isset($aDataDriver['team_id'])         ? (int)$aDataDriver['team_id']       : 0;
                        $aData['is_tester']         = isset($aDataDriver['is_tester'])       ? (int)$aDataDriver['is_tester']     : 0;
                        $aData['is_deleted']        = isset($aDataDriver['is_deleted'])      ? (int)$aDataDriver['is_deleted']    : 0;
                        
                        $id = 0;
                        $infoDriver = $this->driverTable->getDataV4($aData);
                        if ( isset($infoDriver['id']) ) {
                            $id = $infoDriver['id'];
                            $this->driverTable->update($infoDriver['id'], $aData);
                        }
                        else {
                            $id = $this->driverTable->add($aData);
                        }
                        
                    }
                    
                }
            }
        }
        
    }
    
}

