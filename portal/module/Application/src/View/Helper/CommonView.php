<?php

namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Interop\Container\ContainerInterface;

class CommonView extends AbstractHelper
{
    private $aGlobalConfig;
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';

    public function __construct($aGlobalConfig)
    {

        $this->aGlobalConfig            = $aGlobalConfig;
    }

    public function showImage($str)
    {
        $sResult = '';
        if (!empty($str)) {
            $sResult = '<img src="/uploads' . $str . '"/>';
        }
        return $sResult;
    }

    public function showImageV2($str)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $sResult = '';
        if (!empty($str)) {
            $sResult = '<img src="' . $aConfig['url'] . $str . '"/>';
        }
        return $sResult;
    }

    public function showImageBanner($str)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $sResult = '';
        if (!empty($str)) {
            $sResult = '<img src="' . $aConfig['url'] . $str . '" class="d-block w-100" alt="..."/>';
        }
        return $sResult;
    }

    public function showThumbImage($str)
    {
        $sResult = '';
        if (!empty($str)) {
            //$sResult =  STATIC_URL . $str;
            $sResult = '<img src="' . $str . '" style="max-height: 45px;"/>';
        }
        return $sResult;
    }

    public function showImageRow($str)
    {
        $sResult = '';
        if (!empty($str)) {
            //$sResult =  STATIC_URL . $str;
            $sResult = '<img src="/uploads' . $str . '" style="max-height: 30px;"/>';
        }
        return $sResult;
    }

    public function showImageForm($str)
    {
        $sResult = '';
        if (!empty($str)) {
            //$sResult =  STATIC_URL . $str;
            $sResult = '<img src="/uploads' . $str . '" style="max-height: 50px;"/>';
        }
        return $sResult;
    }

    public function viewDateTime($sDateTime)
    {
        $sResult = '';
        if (!empty($sDateTime)) {
            $oDateTime = new \DateTime($sDateTime);
            $sResult = $oDateTime->format('d-m-Y H:i:s');
        }
        return $sResult;
    }

    public function viewDate($sDateTime)
    {
        $sResult = '';
        if (!empty($sDateTime)) {
            $oDateTime = new \DateTime($sDateTime);
            $sResult = $oDateTime->format('d-m-Y');
        }
        return $sResult;
    }

    public static function readmore($text, $num_words = 10)
    {
        $text = strip_tags($text);
        $words = explode(" ", $text, $num_words);
        if (count($words) == $num_words) {
            $words[$num_words - 1] = " ... ";
        }
        return implode(" ", $words);
    }
    
    public static function mySubstr($str, $len = 35)
    {
        $sResult = '';
        $str = trim($str);
        if ( !empty($str) ) {
            $iLenText = mb_strlen($str,'UTF-8');
            if ( $iLenText > $len ) {
                $sResult = mb_substr($str, 0, $len, 'UTF-8') . ' ...';
            }
            else {
                $sResult = $str;
            }
        }
        return $sResult;
    }
    
    public function enTokenRequestUri($iAccountId, $aData)
    {
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT10M');
        $oCurrentDateTime->add($interval);
        $iExpired = $oCurrentDateTime->getTimestamp();
        
        $aEncrypt = array(
            'account_id'        => $iAccountId,
            'data_id'           => isset($aData['id']) ? (int)$aData['id'] : 0,
            'company_id'        => isset($aData['company_id']) ? (int)$aData['company_id'] : 0,
            'card_partner_id'   => isset($aData['card_partner_id']) ? (int)$aData['card_partner_id'] : 0,
            'expired_at'        => $iExpired
        );
        
        $sJsonEncode = json_encode($aEncrypt);
        $sResult = openssl_encrypt($sJsonEncode, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        $sResult = urlencode($sResult);
        return trim($sResult);
    }
    
    public function checkExpiryCard($sExpiryDate)
    {
        $bResult = false;
        
        if ( !empty($sExpiryDate) ) {
            $oValidatorDate = new \Laminas\Validator\Date(['format' => 'Y-m-d', 'strict' => true]);
            $isValid = $oValidatorDate->isValid($sExpiryDate);
            
            if ( $isValid ) {
                $oDateTime = new \Datetime();
                $iCurrent = $oDateTime->getTimestamp();
                
                $oDateTime = new \Datetime($sExpiryDate);
                $iExpiry = $oDateTime->getTimestamp();
                
                if ( $iCurrent > $iExpiry ) {
                    $bResult = true;
                }
            }
        }
        
        return $bResult;
    }
}
