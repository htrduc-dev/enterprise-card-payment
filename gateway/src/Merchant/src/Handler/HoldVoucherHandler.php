<?php
namespace Merchant\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use Merchant\Model\MerchantTable;


use function json_encode;
use Merchant\Model\MerVoucherCampaignTable;
use Merchant\Service\MerVoucherManager;
use Merchant\Model\MerVoucherTable;

class HoldVoucherHandler implements RequestHandlerInterface
{
    private $merchantTable;
    private $merVoucherCampaignTable;
    private $merVoucherTable;
    
    protected $infoMerchant;
    protected $aResultData;
    
    public function __construct(MerchantTable $merchantTable, MerVoucherCampaignTable $merVoucherCampaignTable, MerVoucherTable $merVoucherTable)
    {
        $this->merchantTable                = $merchantTable;
        $this->merVoucherCampaignTable      = $merVoucherCampaignTable;
        $this->merVoucherTable              = $merVoucherTable;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aRequestParam = $oRequest->getParsedBody();
        $this->writeFile(json_encode($aRequestParam));
        
        $this->validateParam($aRequestParam);
        $this->checkSignature($aRequestParam);
        $this->validateMerchant($aRequestParam);
        
        $aRequestParam['voucher_campaign_id'] = $this->addDataCampaign($aRequestParam);
        $this->addMultiVoucher($aRequestParam);
        
        $aResult = array(
            'result' => 0,
            'message' => 'Thành công',
            'data' => $this->aResultData
        );
        return new JsonResponse($aResult);
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( empty($aParam['merchant_code']) ) $checkParam = false;
        if ( empty($aParam['voucher_price']) ) $checkParam = false;
        if ( empty($aParam['voucher_number']) ) $checkParam = false;
        if ( empty($aParam['signature']) ) $checkParam = false;
        
        if ( !isset($aParam['voucher_price']) || (int)$aParam['voucher_price'] < 5000 ) $checkParam = false;
        if ( !isset($aParam['voucher_number']) ||  (int)$aParam['voucher_number'] < 1 ) $checkParam = false;
        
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
        $this->infoMerchant = $this->merchantTable->getDataByCode($aParam['merchant_code']);
        if ( !isset($this->infoMerchant['id']) ) {
            $aResult = array(
                'result' => 80,
                'message' => 'Merchant không tồn tại',
            );
            echo json_encode($aResult);
            exit();
        }
        
        $sSignature = $aParam['merchant_code'];
        $sSignature = $sSignature ."|". $aParam['voucher_price'];
        $sSignature = $sSignature ."|". $aParam['voucher_number'];
        
        $sSignature = hash_hmac("sha256", $sSignature, $this->infoMerchant['merchant_key']);
        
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
    
    protected function validateMerchant($aParam)
    {
        $aFilter = array(
            'merchant_id'           => $this->infoMerchant['id'],
            'voucher_price'         => $aParam['voucher_price'],
            'voucher_number'        => $aParam['voucher_number'],
        );
        $infoValidData = $this->merchantTable->validateHoldVoucher($aFilter);
        if ( $infoValidData['result'] != 0 ) {
            $aResult = array(
                'result' => $infoValidData['result'],
                'message' => $infoValidData['message'],
                'data' => []
            );
            echo json_encode($aResult);
            exit();
        }
    }
    
    protected function addDataCampaign($aParam)
    {
        $aFilterOption = array(
            'company_id' => $this->infoMerchant['company_id'],
            'merchant_id' => $this->infoMerchant['id'],
        );
        $optionCampaign = $this->merVoucherCampaignTable->getOption($aFilterOption);
        $iNumber = count($optionCampaign) + 1;
        $sCampaignName = $this->infoMerchant['name'] .' - lô '. $iNumber;
        
        $aDataCampaign = array(
            'company_id'        => $this->infoMerchant['company_id'],
            'province_id'       => $this->infoMerchant['province_id'],
            'name'              => $sCampaignName,
            'number_voucher'    => $aParam['voucher_number'],
            'status'            => 1,
            'merchant_id'       => $this->infoMerchant['id'],
        );
        
        $iVoucherCampaignId = $this->merVoucherCampaignTable->add($aDataCampaign);   
        return $iVoucherCampaignId;
    }
    
    protected function addMultiVoucher($aParam)
    {
        
        
        $iCompanyId     = $this->infoMerchant['company_id'];
        $iProvinceId    = $this->infoMerchant['province_id'];
        $iCategoryId    = 0;
        $iVoucherNumber = $aParam['voucher_number'];
        
        $oCurrentDateTime = new \Datetime();
        $sStartDate = $oCurrentDateTime->format('Y-m-d');
        $interval = new \DateInterval('P1M');
        $oCurrentDateTime->add($interval);
        $sEndDate = $oCurrentDateTime->format('Y-m-d');
        
        
        $aInsertData = array(
            'company_id'        => $iCompanyId,
            'province_id'       => $iProvinceId,
            'balance'           => $aParam['voucher_price'],
            'start_date'        => $sStartDate,
            'end_date'          => $sEndDate,
            'campaign_id'       => $aParam['voucher_campaign_id'],
            'category_id'       => $iCategoryId,
            'status'            => 1,
        );
        
        
        $sPrefix = str_pad($iCompanyId, 3, '0', STR_PAD_LEFT);
        $sPrefix = $sPrefix . str_pad($iProvinceId, 3, '0', STR_PAD_LEFT);
        
        $oMerVoucherManager = new MerVoucherManager();
        
        for ($i=0; $i<$iVoucherNumber; $i++) {
            $sCardNumber = $oMerVoucherManager->generateCardNumber($sPrefix);
            
            $aInsertData['card_prefix'] = $oMerVoucherManager->getCardPrefix($sCardNumber);
            $aInsertData['card_suffix'] = $oMerVoucherManager->getCardSuffix($sCardNumber);
            $aInsertData['card_token'] = $oMerVoucherManager->encrypt($sCardNumber);
            $aInsertData['card_number'] = $oMerVoucherManager->enCardNumber($sCardNumber);
            
            $aInsertData['voucher_id'] = $this->merVoucherTable->add($aInsertData);
            if ( (int)$aInsertData['voucher_id'] > 0 ) {
                $sUrlQR = $oMerVoucherManager->createQR($aInsertData);
                if ( !empty($sUrlQR) ) {
                    $this->merVoucherTable->update($aInsertData['voucher_id'], ['qr_url' => $sUrlQR]);
                }
            }
            
            $this->aResultData[] = array(
                'voucher_id'        => $aInsertData['voucher_id'],
                'voucher_token'     => $aInsertData['card_token'],
                'voucher_money'     => $aInsertData['balance'],
                'expiry_date'       => $aInsertData['end_date'],
                'voucher_number'    => $sCardNumber,
            );
        }
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Merchant Hold: ". $str ."\n";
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

