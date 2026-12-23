<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use SynModule\Model\DriverTable;
use TaxiModule\Service\DriverManager;
use App\MyLog\MySyslogUdp;

use hash_hmac;
use json_encode;

class QrDriverHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $driverTable;
    private $oMySyslogUdp;
    
    public function __construct(CompanyTable $companyTable, DriverTable $driverTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->driverTable              = $driverTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.QrDriverHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        //$this->validateCard($aRequestParam);
        
        $aFilter = array(
            'company_id' => (int)$aRequestParam['company_id'],
            'driver_id' => (int)$aRequestParam['driver_id'],
        );
        $infoDriver = $this->driverTable->getDataV2($aFilter);
        
        if ( isset($infoDriver['id']) ) {
            if ( empty($infoDriver['qr_data']) ) {
                $oDriverManager = new DriverManager();
                $sQrData = $oDriverManager->createQR($infoDriver);
                
                $aDataUpdate = array(
                    'qr_data' => $sQrData,
                );
                $this->driverTable->update($infoDriver['id'], $aDataUpdate);
                $infoDriver['qr_data'] = $sQrData;
            }
            
            $aResult['data'] = array(
                'driver_id' => $infoDriver['driver_id_mlo'],
                'fullname' => $infoDriver['fullname'],
                'phone' => $infoDriver['phone'],
                'driver_code' => $infoDriver['driver_code'],
                'qr_data' => $infoDriver['qr_data']
            );
        }
        else {
            $aResult = array(
                'result' => 1000,
                'message' => 'Dữ liệu không tìm thấy',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        
        $aResult = array(
            'result' => 0,
            'message' => '',
            'data' => $aResult['data']
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['driver_id'] < 1 ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['driver_id'];
        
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

