<?php
namespace Voucher\Service;

use Voucher\Model\VoucherTable;
use Application\Model\CompanyTable;
use Mpdf\QrCode\QrCode;
use Mpdf\QrCode\Output\Png;
use Application\Service\FtpClient;

class VoucherManager
{
    private $voucherTable;
    private $companyTable;
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';
    
    public function __construct(VoucherTable $voucherTable, CompanyTable $companyTable)
    {
        $this->voucherTable          = $voucherTable;
        $this->companyTable          = $companyTable;
    }
    
    public function generateCardNumber($sPrefix)
    {
        $sPrefix = '91' . $sPrefix;
        $sNumber11Char = mt_rand(10000000000, 99999999999);
        $sNumberCard = $sPrefix . $sNumber11Char;
        
        return $sNumberCard;
    }
    
    public function getCardPrefix($sCardNumber)
    {
        $sResult = '';
        if ( !empty($sCardNumber) ) {
            $sResult = substr($sCardNumber, 0, 8);
        }
        return $sResult;
    }
    
    public function getCardSuffix($sCardNumber)
    {
        $sResult = '';
        if ( !empty($sCardNumber) ) {
            $sResult = substr($sCardNumber, 15);
        }
        return $sResult;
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
    
    public function enCardNumber($sCardNumber)
    {
        $sResult = '';
        if ( !empty($sCardNumber) ) {
            $sResult = substr($sCardNumber, 0, 8);
            $sResult = $sResult .'******';
            $sResult = $sResult . substr($sCardNumber, 15);
        }
        return $sResult;
    }
    
    public function createQR($infoData, $aConfig)
    {
        $sResult = '';
        $qrCode = new QrCode($infoData['card_token']);
        $output = new Png();
        
        $oDateTime = new \DateTime();
        $iYear = (int)$oDateTime->format('y');
        $iMonth = (int)$oDateTime->format('m');
        
        $sFilename = time() .'-'. $infoData['voucher_id'] .'.png';
        
        $sRequestUri = '/qr-voucher/'. $infoData['company_id'] .'/'. $iYear .'/'. $iMonth;
        $sDestination = $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $sRequestUri;
        
        if ( !is_dir($sDestination) ) {
            mkdir($sDestination, 0777, true);
        }
        
        $sDestinationFilename = $sDestination .'/'. $sFilename;
        $sResult = $sRequestUri .'/'. $sFilename;
        
        $data = $output->output($qrCode, 300);
        file_put_contents($sDestinationFilename, $data);
        
        if ( file_exists($sDestinationFilename) && $aConfig['envi'] == 'online' ) {
            $oFtpClient = new FtpClient();
            $oFtpClient->connect($aConfig['host']);
            $oFtpClient->login($aConfig['user'], $aConfig['pass']);
            
            $oFtpClient->mkdir($sRequestUri, true);
            $oFtpClient->putFromPathV2($sRequestUri, $sDestinationFilename);
        }
        
        return $sResult;
        
    }
}

