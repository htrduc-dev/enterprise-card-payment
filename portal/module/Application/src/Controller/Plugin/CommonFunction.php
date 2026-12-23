<?php
namespace Application\Controller\Plugin;

use Application\Model\ProvinceTable;
use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Application\Service\SendMailer;

class CommonFunction extends AbstractPlugin
{
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';



    public function __construct(ProvinceTable $provinceTable)
    {
        $this->provinceTable = $provinceTable;
    }

    public function getInfoProvince($id)
    {
        $infoResult = $this->provinceTable->getData($id);
        return $infoResult;
    }
    
    public function generatePass($iLength = 10)
    {
        $sResult = '';
        $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
        $pass = array();
        $alphaLength = strlen($alphabet) - 1;
        for ($i = 0; $i < $iLength; $i++) {
            $n = rand(0, $alphaLength);
            $pass[$i] = $alphabet[$n];
        }
        return implode($pass);
    }
    
    public function deTokenRequestUri($sToken)
    {
        $sToken = urldecode($sToken);
        $sToken = base64_decode($sToken);
        $sResult = openssl_decrypt($sToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = trim($sResult);
        return json_decode($sResult, true);
        return $sResult;
    }
    
    public function checkPermission($aDataToken, $infoAccount)
    {
        $bolResult = true;
        if (isset($aDataToken['account_id']) != $infoAccount->id) {
            $bolResult = false;
        }
        
        if ( isset($aDataToken['company_id']) != $infoAccount->company_id ) {
            $bolResult = false;
        }
        
        if ( isset($aDataToken['card_partner_id']) != $infoAccount->id ) {
            $bolResult = false;
        }
        
        return $bolResult;
    }
    
    public function copyImage($aConfig, $srcFile)
    {
        $sRequestUri = '/img/' . date("Y") . '/' . date("m");
        
        $sFileName = basename($srcFile);
        $sResult = $sRequestUri . '/' . $sFileName;
        
        
        $srcFile = realpath($srcFile);
        if (file_exists($srcFile)) {
            if ($aConfig['envi'] == 'online') {
                $oFtpClient = new FtpClient();
                $oFtpClient->connect($aConfig['host']);
                $oFtpClient->login($aConfig['user'], $aConfig['pass']);
                
                $oFtpClient->mkdir($sRequestUri, true);
                $oFtpClient->putFromPathV2($sRequestUri, $srcFile);
            }
            @unlink($srcFile);
        }
        
        return $sResult;
    }
    
    public function copyFile($aConfig, $srcFile)
    {
        
        $sRequestUri = '/file/' . date("Y") . '/' . date("m");
        
        $sFileName = basename($srcFile);
        $sResult = $sRequestUri . '/' . $sFileName;
        
        $srcFile = realpath($srcFile);
        if (file_exists($srcFile)) {
            if ($aConfig['envi'] == 'online') {
                $oFtpClient = new FtpClient();
                $oFtpClient->connect($aConfig['host']);
                $oFtpClient->login($aConfig['user'], $aConfig['pass']);
                
                $oFtpClient->mkdir($sRequestUri, true);
                $oFtpClient->putFromPathV2($sRequestUri, $srcFile);
            }
            @unlink($srcFile);
        }
        
        return $sResult;
    }
    
    
    public function sendMailCard($sEmail, $infoCard)
    {
        if ( !empty($sEmail) ) {
            
            //$template = file_get_contents('./data/template/mail_card_info.html', true);
            //$template = file_get_contents('./data/template/mail_card_info_v02.html', true);
            $template = file_get_contents('./data/template/mail_card_info_v03.html', true);
            $template = str_replace('{{cardName}}', $infoCard['card_name'], $template);
            $template = str_replace('{{partnerName}}', $infoCard['customer_name'], $template);
            
            
            $sCardNumberShow = $infoCard['card_number_show'];
            if ( !empty($infoCard['card_number_show']) ) {
                $sCardNumber = $infoCard['card_number_show'];
                $sCardNumberShow = substr($sCardNumber, 0, 4);
                $sCardNumberShow = $sCardNumberShow .' '. substr($sCardNumber, 4, 4);
                $sCardNumberShow = $sCardNumberShow .' '. substr($sCardNumber, 8, 4);
                $sCardNumberShow = $sCardNumberShow .' '. substr($sCardNumber, 12);
            }
            
            $template = str_replace('{{cardNumber}}', $sCardNumberShow, $template);
            $template = str_replace('{{cardMobile}}', $infoCard['mobile'], $template);
            
            $oSendMailer = new SendMailer();
            $oSendMailer->setTitle('THÔNG TIN THẺ');
            $oSendMailer->setMailTo($sEmail);
            $oSendMailer->setBody($template);
            $oSendMailer->send();
        }
    }

    public function enTokenPass($sToken)
    {
        $sToken = trim($sToken);
        $sToken = openssl_encrypt($sToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sToken = base64_encode($sToken);
        $sToken = urlencode($sToken);
        return $sToken;
    }

    public function deTokenPass($sToken)
    {
        $sToken = urldecode($sToken);
        $sToken = base64_decode($sToken);
        $sResult = openssl_decrypt($sToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = trim($sResult);
        return $sResult;
    }
    
}

