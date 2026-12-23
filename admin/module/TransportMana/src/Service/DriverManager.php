<?php
namespace TransportMana\Service;

use TransportMana\Model\DriverTable;
use Mpdf\QrCode\QrCode;
use Mpdf\QrCode\Output\Png;

class DriverManager
{
    private $driverTable;
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';
    
    public function __construct(DriverTable $driverTable)
    {
        $this->driverTable          = $driverTable;
    }
    
    public function createQR($infoData)
    {
        if ( isset($infoData['id']) ) {
            $str = $infoData['id'] .'.'. $infoData['driver_id_mlo'] .'.'. $infoData['company_id'];
            $str = $str .'.'. $infoData['province_id'] .'.'. $infoData['driver_code'] .'.'. $infoData['phone'];
            
            $sQrData = $this->encrypt($str);
            
            $sQrUrl = '';
            $qrCode = new QrCode($sQrData);
            $output = new Png();
            
            $oDateTime = new \DateTime();
            $iYear = (int)$oDateTime->format('y');
            $iMonth = (int)$oDateTime->format('m');
            
            $sFilename = time() .'-'. $infoData['id'] .'.png';
            
            $sRequestUri = '/qr-driver/'. $infoData['company_id'] .'/'. $iYear .'/'. $iMonth;
            $sDestination = $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $sRequestUri;
            
            if ( !is_dir($sDestination) ) {
                mkdir($sDestination, 0777, true);
            }
            
            $sDestinationFilename = $sDestination .'/'. $sFilename;
            $sQrUrl = $sRequestUri .'/'. $sFilename;
            
            $data = $output->output($qrCode, 300);
            file_put_contents($sDestinationFilename, $data);
            
            $aDataUpdate = array(
                'qr_data' => $sQrData,
                'qr_url' => $sQrUrl,
            );
            $this->driverTable->update($infoData['id'], $aDataUpdate);
        }
        
    }
    
    public function encrypt($str)
    {
        $sResult = openssl_encrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        return trim($sResult);
    }
    
    public function decrypt($str)
    {
        $str = base64_decode($str);
        $sResult = openssl_decrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        return trim($sResult);
    }
    
    public function generateQRCode($infoCard)
    {
        $sResult = '';
        $qrCode = new QrCode($infoCard['card_token']);
        $output = new Png();
        
        $oDateTime = new \DateTime();
        $iYear = (int)$oDateTime->format('y');
        $iMonth = (int)$oDateTime->format('m');
        
        $sFilename = time() .'-'. $infoCard['card_id'] .'.png';
        
        $sRequestUri = '/qr-driver/'. $infoCard['company_id'] .'/'. $iYear .'/'. $iMonth;
        $sDestination = $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $sRequestUri;
        
        if ( !is_dir($sDestination) ) {
            mkdir($sDestination, 0777, true);
        }
        
        $sDestinationFilename = $sDestination .'/'. $sFilename;
        $sResult = $sRequestUri .'/'. $sFilename;
        
        $data = $output->output($qrCode, 300);
        file_put_contents($sDestinationFilename, $data);
        
        return $sResult;
    }
}

