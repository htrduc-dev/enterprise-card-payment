<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CompanyTable;
use TaxiModule\Model\CardPayTransTable;

use function json_encode;
use function hash_hmac;
use App\MyLog\MySyslogUdp;

class ClientTransHistoryHandler implements RequestHandlerInterface
{
    private $companyTable;
    private $cardPayTransTable;
    private $oMySyslogUdp;
    
    public function __construct(CompanyTable $companyTable, CardPayTransTable $cardPayTransTable, MySyslogUdp $oMySyslogUdp)
    {
        $this->companyTable             = $companyTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->oMySyslogUdp             = $oMySyslogUdp;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        //$this->writeFile(json_encode($aRequestParam));
        $this->oMySyslogUdp->infoRequest($oRequest, 'TaxiModule.ClientTransHistoryHandler');
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        
        $iPage = (int)$aRequestParam['page'];
        $iLimit = (int)$aRequestParam['limit'];
        
        if ($iPage < 1) $iPage = 1;
        if ( $iLimit < 1 || $iLimit > 30 ) $iLimit = 10;
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aFilter = array(
            'company_id'    => (int)$aRequestParam['company_id'],
            'client_phone'  => $aRequestParam['client_phone'],
            'client_id'     => (int)$aRequestParam['client_id'],
            'limit'         => $iLimit,
            'offset'        => $iOffset,
        );
        $aResultData = $this->processResponse($aFilter);
        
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
        if ( $aParam['client_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['client_phone']) ) $checkParam = false;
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
        $sSignature = $sSignature ."|". $aParam['client_id'];
        $sSignature = $sSignature ."|". $aParam['client_phone'];
        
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
    
    protected function processResponse($aFilter)
    {
        $aResultData = $this->cardPayTransTable->getListHistoryByClient($aFilter);
        
        foreach ($aResultData as &$item) {
            $item['trans_type_name'] = '';
            $item['trans_type_name_vn'] = '';
            $item['trans_type_name_en'] = '';
            if ( $item['trans_type'] == 1 ) {
                $item['trans_type_name']        = 'Tự động';
                $item['trans_type_name_vn']     = 'Tự động';
                $item['trans_type_name_en']     = 'Automatic';
            }
            elseif ( $item['trans_type'] == 2 ) {
                $item['trans_type_name']        = 'Nhập PIN';
                $item['trans_type_name_vn']     = 'Nhập PIN';
                $item['trans_type_name_en']     = 'Enter PIN';
            }
            elseif ( $item['trans_type'] == 3 ) {
                $item['trans_type_name'] = 'QR động';
                $item['trans_type_name_vn'] = 'QR động';
                $item['trans_type_name_en'] = 'Dynamic QR';
            }
        }
        
        return $aResultData;
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') .": Client Trans History ". $str ."\n";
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

