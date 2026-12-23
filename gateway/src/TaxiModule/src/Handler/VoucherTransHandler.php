<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\VoucherTable;
use TaxiModule\Model\VoucherTransTable;
use App\MyLog\MySyslogUdp;

use function json_encode;
use function json_decode;
use function hash_hmac;

class VoucherTransHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $voucherTable;
    private $voucherTransTable;
    private $oMySyslogUdp;
    
    protected $aVoucherTrans = array();
    
    public function __construct(CompanyTable $companyTable, VoucherTable $voucherTable, VoucherTransTable $voucherTransTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->voucherTable             = $voucherTable;
        $this->voucherTransTable        = $voucherTransTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.VoucherCheckHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateVoucher($aRequestParam);
        
        
        $aTransData = [
            'driver_company_id'             => $aRequestParam['company_id'],
            'driver_province_id'            => $aRequestParam['province_id'],
            'trans_id'                      => $aRequestParam['request_id'],
        ];
        
        $infoRequest = [];
        if ( !empty($aRequestParam['request_info']) ) {
            $infoRequest = json_decode($aRequestParam['request_info'], true);
            
            $aTransData['taxi_id'] = isset($infoRequest['taxi_id']) ? $infoRequest['taxi_id'] : 0;
            $aTransData['taxi_code'] = isset($infoRequest['taxi_code']) ? $infoRequest['taxi_code'] : '';
            $aTransData['taxi_serial'] = isset($infoRequest['taxi_serial']) ? $infoRequest['taxi_serial'] : '';
            
            $aTransData['driver_id'] = isset($infoRequest['driver_id']) ? $infoRequest['driver_id'] : 0;
            $aTransData['driver_phone'] = isset($infoRequest['driver_phone']) ? $infoRequest['driver_phone'] : '';
            $aTransData['driver_name'] = isset($infoRequest['driver_name']) ? $infoRequest['driver_name'] : '';
            $aTransData['driver_code'] = isset($infoRequest['driver_code']) ? $infoRequest['driver_code'] : '';
            
            $aTransData['client_id'] = isset($infoRequest['client_id']) ? $infoRequest['client_id'] : 0;
            $aTransData['client_phone'] = isset($infoRequest['client_phone']) ? $infoRequest['client_phone'] : '';
            $aTransData['client_code'] = isset($infoRequest['client_code']) ? $infoRequest['client_code'] : '';
        }
        
        $iTotalMoney = 0;
        $iTotalTrans = count($this->aVoucherTrans);
        $aResultData = [
            'total_voucher' => $iTotalTrans,
            'total_money' => 0,
            'voucher_list' => [],
        ];
        
        if ( $iTotalTrans > 0 ) {
            foreach ( $this->aVoucherTrans as $item ) {
                $aTransData['card_company_id']      = $item['card_company_id'];
                $aTransData['card_province_id']     = $item['card_province_id'];
                $aTransData['voucher_id']           = $item['voucher_id'];
                $aTransData['voucher_amount']       = $item['voucher_amount'];
                $aTransData['card_number']          = $item['card_number'];
                $aTransData['card_token']           = $item['card_token'];
                
                $iTotalMoney = $iTotalMoney + $item['voucher_amount'];
                $aResultData['voucher_list'][] = array(
                    'voucher_id' => $item['voucher_id'],
                    'voucher_amount' => $item['voucher_amount'],
                    'voucher_number' => $item['card_number'],
                    'voucher_token' => $item['card_token'],
                );
                
                $iTrans = $this->voucherTransTable->add($aTransData);
                $this->voucherTransTable->finishTransaction(['trans_id' => $iTrans]);
            }
        }
        
       
        $aResultData['total_money'] = $iTotalMoney;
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
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['province_id'] < 1 ) $checkParam = false;
        if ( $aParam['driver_id'] < 1 ) $checkParam = false;
        if ( $aParam['request_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['voucher_data']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['province_id'];
        $sSignature = $sSignature ."|". $aParam['driver_id'];
        $sSignature = $sSignature ."|". $aParam['driver_phone'];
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
    
    protected function validateVoucher($aParam)
    {
        $aVoucherToken = json_decode($aParam['voucher_data'], true);
        foreach ($aVoucherToken as $item) {           
            $sToken = isset($item['voucher_token']) ? trim($item['voucher_token']) : '';
            if ( !empty($sToken)) {
                $infoData = $this->voucherTable->getDataByToken($sToken);
                if ( isset($infoData['id']) ) {
                    $aFilter = array(
                        'company_id'        => $aParam['company_id'],
                        'request_id'        => $aParam['request_id'],
                        'voucher_id'        => $infoData['id'],
                    );
                    $infoValidData = $this->voucherTransTable->validateCheck($aFilter);
                    
                    if ( $infoValidData['result'] == 0 ) {
                        $this->aVoucherTrans[] = array(
                            'card_company_id'       => $infoData['company_id'],
                            'card_province_id'      => $infoData['province_id'],
                            'voucher_id'            => $infoData['id'],
                            'voucher_amount'        => $infoData['balance'],
                            'card_number'           => $infoData['card_number'],
                            'card_token'            => $infoData['card_token'],
                            'merchant_id'           => $infoData['merchant_id'],
                        );
                    }
                }
            }
        }
        
        
        $iTotalVoucherRequest = count($aVoucherToken);
        $iTotalVoucherTrans = count($this->aVoucherTrans);
        
        if ($iTotalVoucherRequest != $iTotalVoucherTrans) {
            $aResult = array(
                'result' => 56,
                'message' => 'Số lượng Voucher thanh toán không hợp lệ',
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
        
        
        
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Voucher trans : ". $str ."\n";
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

