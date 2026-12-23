<?php
namespace TaxiModule\Service;

use Mpdf\QrCode\QrCode;
use Mpdf\QrCode\Output\Png;

use function hash_hmac;
use function time;

class QrGeneratorService
{
    private $aGlobalConfig;
    
    private $aIndexSum = [15, 1, 7, 2, 5, 9, 10, 11, 16, 13, 4, 3, 6, 8, 12, 14];
    private $aIndexCheckSum = [3, 25, 50];
    private $multiply = 9;
    
    public function __construct($aGlobalConfig)
    {
        $this->aGlobalConfig                = $aGlobalConfig;
    }
    
    public function generate($aQrGenerator)
    {
        $aConfigCommon = $this->aGlobalConfig['config_common'];
        
        $aResult    = [];
        $sDataQr    = '';
        $sQrUrl     = '';
        
        $sPrefix = $this->getPrefix($aQrGenerator);
        $sDataQr = uniqid($sPrefix);
        $sDataQr = strtoupper($sDataQr);
        
        $iSum = 0;
        foreach ($this->aIndexSum as $i) {
            if ( isset($sDataQr[$i]) ) {
                $iSum = $iSum + (int)$sDataQr[$i];
            }
        }
        
        $iSumMul = $iSum * $this->multiply;
        
        $sHashHmac = hash_hmac('sha256', (String)$iSumMul, $aConfigCommon['qr_generator_key']);
        $sHashHmac = (String)$sHashHmac;
        
        $sCheckSum = '';
        foreach ($this->aIndexCheckSum as $j) {
            $sCheckSum = $sCheckSum . (int)substr($sHashHmac, $j, 1);
        }
        
        $aResult['data_qr'] = $sDataQr . $sCheckSum;
        
        
        //-- Create File
        $qrCode = new QrCode($aResult['data_qr']);
        $output = new Png();
        
        $oDateTime = new \DateTime();
        $iYear = (int)$oDateTime->format('Y');
        $iMonth = (int)$oDateTime->format('m');
        $iDay = (int)$oDateTime->format('d');
        
        $sFilename = time() .'.png';
        
        $sRequestUri = '/qr-payment/'. $aQrGenerator['company_id'] .'/'. $iYear .'/'. $iMonth .'/'. $iDay;
        $sDestination = $_SERVER['DOCUMENT_ROOT'] . $sRequestUri;
        
        if ( !is_dir($sDestination) ) {
            mkdir($sDestination, 0777, true);
        }
        
        $sProtocol = strpos(strtolower($_SERVER['SERVER_PROTOCOL']), 'https') === FALSE ? 'http' : 'https';
        $sDomainLink = $sProtocol . '://' . $_SERVER['HTTP_HOST'];
        
        $sDestinationFilename = $sDestination .'/'. $sFilename;
        $aResult['url_qr'] = $sDomainLink . $sRequestUri .'/'. $sFilename;
        
        $data = $output->output($qrCode, 300);
        file_put_contents($sDestinationFilename, $data);
        
        
        return $aResult;
    }
    
    public function checkValid($aData)
    {
        $bolResult = false;
        $sDataQr = $aData['data_qr'];
        if ( !empty($sDataQr) ) {
            
            $aConfigCommon = $this->aGlobalConfig['config_common'];
            
            $iSum = 0;
            $iMultiply = 3;
            foreach ($this->aIndexSum as $i) {
                if ( isset($sDataQr[$i]) ) {
                    $iSum += (int)$sDataQr[$i];
                }
            }
            
            $iSumMul = $iSum * $this->multiply;;
            
            $sHashHmac = hash_hmac('sha256', (String)$iSumMul, $aConfigCommon['qr_generator_key']);
            $sHashHmac = (String)$sHashHmac;
            
            $sCheckSum = '';
            foreach ($this->aIndexCheckSum as $j) {
                $sCheckSum = $sCheckSum . (int)substr($sHashHmac, $j, 1);
            }
            
            $sSuffix = substr($sDataQr, -3);
            if ($sCheckSum == $sSuffix) {
                $bolResult = true;
            }
        }
        
        return $bolResult;
    }
    
    protected function getPrefix($aQrGenerator) 
    {
        $aConfigCommon = $this->aGlobalConfig['config_common'];
        
        $sPrefix = str_pad($aQrGenerator['company_id'], 2, '0', STR_PAD_LEFT);
        if ( $aConfigCommon['envi'] == 'LOCAL' ) {
            $sPrefix = $sPrefix . '1';
        }
        elseif ( $aConfigCommon['envi'] == 'DEV' ) {
            $sPrefix = $sPrefix . '2';
        }
        elseif ( $aConfigCommon['envi'] == 'STA' ) {
            $sPrefix = $sPrefix . '3';
        }
        elseif ( $aConfigCommon['envi'] == 'PRO' ) {
            $sPrefix = $sPrefix . '4';
        }
        else {
            $sPrefix = $sPrefix . '0';
        }
        
        $sPrefix = $sPrefix . $aQrGenerator['type'];
        
        return $sPrefix;
    }
}

