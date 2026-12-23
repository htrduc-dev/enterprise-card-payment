<?php
namespace TaxiModule\Service;

class VoucherManager
{
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';
    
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
}

