<?php
namespace Card\Service;

use Card\Model\CardPrefixTable;
use Application\Model\CompanyTable;
use Mpdf\QrCode\QrCode;
use Mpdf\QrCode\Output\Png;
use Laminas\Crypt\Password\Bcrypt;
use Application\Service\FtpClient;

class CardManager
{
    private $cardPrefixTable;
    private $companyTable;
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';
    
    public function __construct(CardPrefixTable $cardPrefixTable, CompanyTable $companyTable)
    {
        $this->cardPrefixTable          = $cardPrefixTable;
        $this->companyTable             = $companyTable;
    }
    
    public function getCardPrefix($aData)
    {
        $sResult = '';
        $infoCardPrefix = $this->cardPrefixTable->getDataV2($aData);
        
        if ( isset($infoCardPrefix['id']) ) {
            $sResult = $infoCardPrefix['card_prefix'];
        }
        return $sResult;
    }
    
    public function generateCardNumber($sPrefix)
    {
        $aSumTable = array(array(0,1,2,3,4,5,6,7,8,9), array(0,2,4,6,8,1,3,5,7,9));
        $sNumber9Char = mt_rand(100000000, 999999999);
        $sNumberCard = $sPrefix . $sNumber9Char;
        
        $length = strlen($sNumberCard);
        $sum = 0;
        $flip = 1;
        // Sum digits (last one is check digit, which is not in parameter)
        for($i=$length-1; $i>=0; --$i) $sum += $aSumTable[$flip++ & 0x1][$sNumberCard[$i]];
        // Multiply by 9
        $sum *= 9;
        
        // Last digit of sum is check digit
        $iSuffix = (int)substr($sum,-1,1);
        
        $sNumberCard = $sNumberCard . $iSuffix;
        
        return $sNumberCard;
    }
    
    public function getCardSuffix($sCardNumber)
    {
        $sResult = '';
        if ( !empty($sCardNumber) ) {
            $sResult = substr($sCardNumber, -6);
        }
        return $sResult;
    }
    
    public function enCardNumber($sCardNumber)
    {
        $sResult = '';
        if ( !empty($sCardNumber) ) {
            $sResult = substr($sCardNumber, 0, 6);
            $sResult = $sResult .'****';
            $sResult = $sResult . substr($sCardNumber, -6);
        }
        return $sResult;
    }
    
    public function encrypt($aFilter) 
    {
        $str = trim($aFilter['card_number']);
        $sResult = openssl_encrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        return trim($sResult);
    }
    
    public function decrypt($aFilter) 
    {
        $str = $aFilter['card_token'];
        if ( strlen($str) > 55 ) {
            $sCardToken = base64_decode($aFilter['card_token']);
        }
        else {
            $sCardToken = $aFilter['card_token'];
        }
        $sResult = openssl_decrypt($sCardToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        return trim($sResult);
    }
    
    public function encryptV2($sCardNumber)
    {
        $str = trim($sCardNumber);
        $sResult = openssl_encrypt($str, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        return trim($sResult);
    }
    
    public function decryptV2($sCardToken)
    {
        $sResult = '';
        if ( !empty($sCardToken) ) {
            $sCardToken = base64_decode($sCardToken);
            $sResult = openssl_decrypt($sCardToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        }
        return trim($sResult);
    }
    
    public function generateQRCode($infoCard, $aConfig)
    {
        $sResult = '';
        $qrCode = new QrCode($infoCard['card_token']);
        $output = new Png();
        
        $oDateTime = new \DateTime();
        $iYear = (int)$oDateTime->format('y');
        $iMonth = (int)$oDateTime->format('m');
        
        $sFilename = time() .'-'. $infoCard['card_id'] .'.png';
        
        $sRequestUri = '/qr-card/'. $infoCard['company_id'] .'/'. $iYear .'/'. $iMonth;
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
    
    public function createPin($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $oBcrypt = new Bcrypt();
            $sResult = $oBcrypt->create($str);
        }
        return $sResult;
    }
    
    protected function getCompanyPrivateKey($iCompanyId)
    {
        if ( empty($this->cryptKey) ) {
            $infoData = $this->companyTable->getData($iCompanyId);
            if ( isset($infoData['id']) ) {
                $this->cryptKey = $infoData['internal_key'];
            }
        }
        return $this->cryptKey;
    }
}

