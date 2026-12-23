<?php
namespace TaxiModule\Service;

use Laminas\Crypt\Password\Bcrypt;
use Mpdf\QrCode\QrCode;
use Mpdf\QrCode\Output\Png;

class CardManager
{
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';
    
    public function encrypt($aFilter)
    {
        $str = trim($aFilter['card_number']);
        $sResult = openssl_encrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        //$sResult = base64_encode($sResult);
        return trim($sResult);
    }
    
    public function decrypt($aFilter)
    {
        $str = trim($aFilter['card_token']);
        if ( strlen($str) > 55 ) {
            $sCardToken = base64_decode($aFilter['card_token']);
        }
        else {
            $sCardToken = $aFilter['card_token'];
        }
        $sResult = openssl_decrypt($sCardToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        return trim($sResult);
    }
    
    public function encryptV2($str)
    {
        $str = trim($str);
        $sResult = openssl_encrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        return trim($sResult);
    }
    
    public function decryptV2($str)
    {
        $str = base64_decode($str);
        $sResult = openssl_decrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        return trim($sResult);
    }
    
    public function createPin($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $oBcrypt = new Bcrypt();
            $sResult = $oBcrypt->create($str);
        }
        return $sResult;
    }
    
    public function createQrPayment($infoData)
    {
        $aResult = [];
        $sDataQr = '';
        $sUrlQr = '';
        
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT3M');
        $oCurrentDateTime->add($interval);
        $aResult['expired_at'] = $oCurrentDateTime->format('Y-m-d H:i:s');
        $iExpired = $oCurrentDateTime->getTimestamp();
        
        $sDataQr = json_encode([
            'trans_id'      => $infoData['id'],
            'expired_at'    => $iExpired
        ]);
        $aResult['data_qr'] = $this->encryptV2($sDataQr);
        
        $qrCode = new QrCode($aResult['data_qr']);
        $output = new Png();
        
        $oDateTime = new \DateTime();
        $iYear = (int)$oDateTime->format('Y');
        $iMonth = (int)$oDateTime->format('m');
        $iDay = (int)$oDateTime->format('d');
        
        $sFilename = time() .'-'. $infoData['id'] .'.png';
        
        $sRequestUri = '/qr-payment/'. $infoData['driver_company_id'] .'/'. $iYear .'/'. $iMonth .'/'. $iDay;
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
}

