<?php

namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Application\Model\ProvinceTable;

use Setting\Model\CompanyConfigTable;
use function base64_decode;
use function json_decode;
use function date;
use Application\Service\FtpClient;
use CardPartner\Model\CardPartnerTable;
use Account\Model\AgencyTable;
use Laminas\Crypt\Password\Bcrypt;
use Application\Service\SendMailer;

class CommonFunction extends AbstractPlugin
{
    private $provinceTable;
    private $cardPartnerTable;
    private $agencyTable;
    private $companyConfigTable;

    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';

    public function __construct(ProvinceTable $provinceTable, CardPartnerTable $cardPartnerTable, AgencyTable $agencyTable, CompanyConfigTable $companyConfigTable)
    {
        $this->provinceTable        = $provinceTable;
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->agencyTable          = $agencyTable;
        $this->companyConfigTable   = $companyConfigTable;
    }

    public function generatePartnerCode($aParam)
    {
        $sResult = '';
        /*
        if ( isset($aParam['province_id']) ) {
            $infoProvince = $this->provinceTable->getData($aParam['province_id']);
            if ( !empty($infoProvince['abbr']) ) {
                $sResult = $infoProvince['abbr'];
            }
            if ( isset($aParam['card_partner_id']) ) {
                $sResult = $sResult . str_pad($aParam['card_partner_id'], 6, '0', STR_PAD_LEFT);
            }
        }
        */

        if (isset($aParam['card_partner_id'])) {
            $sResult = 'CUS' . str_pad($aParam['card_partner_id'], 6, '0', STR_PAD_LEFT);
        }

        return $sResult;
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
    }
    
    public function deSessionUpload($sToken)
    {
        $sToken = urldecode($sToken);
        $sToken = base64_decode($sToken);
        $sResult = openssl_decrypt($sToken, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = trim($sResult);
        return json_decode($sResult, true);
    }

    public function checkPermission($aDataToken, $infoAccount)
    {
        $bolResult = true;
        if (isset($aDataToken['account_id']) != $infoAccount->id) {
            $bolResult = false;
        }

        if (isset($aDataToken['company_id']) != $infoAccount->company_id) {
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
            elseif ( $aConfig['envi'] == 'local' ) {
                $this->localImageCopy($srcFile, $sRequestUri, $sFileName);
            }
            @unlink($srcFile);
        }

        return $sResult;
    }

    public function copyImageForVoucher($aConfig, $srcFile)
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
            $this->localImageCopy($srcFile, $sRequestUri, $sFileName);
            @unlink($srcFile);
        }

        return $sResult;
    }

    protected function localImageCopy($srcFile, $sRequestUri, $sFileName)
    {
        $uploadDir = "./public/uploads";
        $uploadDir = realpath($uploadDir);
        $sMainUploadDir = $uploadDir . $sRequestUri;
        if (!file_exists($sMainUploadDir)) {
            mkdir($sMainUploadDir, 0777, true);
        }
        $sMainUploadDir = $sMainUploadDir . "/" . $sFileName;
        rename($srcFile, $sMainUploadDir);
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

    public function getListProvince()
    {
        $aResult = $this->provinceTable->fetchArray();
        return $aResult;
    }

    public function getListAgency($aFilter)
    {
        $aResult = $this->agencyTable->fetchArray($aFilter);
        return $aResult;
    }

    public function getInfoCardPartner($id)
    {
        $infoData = array();
        $id = (int)$id;
        if ($id > 0) {
            $infoData = $this->cardPartnerTable->getData($id);
        }
        return $infoData;
    }

    public function getInfoAgency($id)
    {
        $infoData = array();
        $id = (int)$id;
        if ($id > 0) {
            $infoData = $this->agencyTable->getData($id);
        }
        return $infoData;
    }

    public function getInfoCompanyConfig($infoAccount)
    {
        $aFilter = [
            'company_id' => $infoAccount['company_id'],
        ];
        $infoData = $this->companyConfigTable->getDataV3($aFilter);

        return $infoData;
    }

    public function processLimit($infoAccount, $iLimit)
    {
        $optionPaging = $this->optionPaging();
        $iLimit = (int)$iLimit;

        if (!in_array($iLimit, $optionPaging, true)) {
            $iLimit = 30;
        }

        if (isset($infoAccount['id'])) {
            if ($iLimit != $infoAccount['pagination_limit']) {
                $this->agencyTable->update($infoAccount['id'], array('pagination_limit' => $iLimit));
            }
        }

        return $iLimit;
    }


    public function optionPaging()
    {
        return array(
            10 => 10,
            20 => 20,
            30 => 30,
            50 => 50,
            100 => 100,
        );
    }

    public function noSign($str)
    {
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", 'a', $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", 'e', $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", 'i', $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", 'o', $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", 'u', $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", 'y', $str);
        $str = preg_replace("/(đ)/", 'd', $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", 'A', $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", 'E', $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", 'I', $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", 'O', $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", 'U', $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", 'Y', $str);
        $str = preg_replace("/(Đ)/", 'D', $str);
        //$str = str_replace(" ", "-", str_replace("&*#39;","",$str));
        return $str;
    }

    public function noSignLower($str)
    {
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", 'a', $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", 'e', $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", 'i', $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", 'o', $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", 'u', $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", 'y', $str);
        $str = preg_replace("/(đ)/", 'd', $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", 'A', $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", 'E', $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", 'I', $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", 'O', $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", 'U', $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", 'Y', $str);
        $str = preg_replace("/(Đ)/", 'D', $str);
        //$str = str_replace(" ", "-", str_replace("&*#39;","",$str));
        return strtolower($str);
    }

    public function sendMailCardPartnerLogin($iCardPartnerId)
    {
        $infoCardPartner = $this->cardPartnerTable->getData($iCardPartnerId);
        if (isset($infoCardPartner['id'])) {
            $sPass = $this->generatePass();
            $bcrypt = new Bcrypt();
            $passwordHash = $bcrypt->create($sPass);
            $aDataUpdate['partner_pass'] = $passwordHash;
            $this->cardPartnerTable->update($infoCardPartner['id'], ['partner_pass' => $passwordHash]);

            $template = file_get_contents('./data/template/mail_partner_ac_v3.html', true);
            $template = str_replace('{{partnerName}}', $infoCardPartner['name'], $template);
            $template = str_replace('{{partnerUsername}}', $infoCardPartner['partner_username'], $template);
            $template = str_replace('{{partnerPassword}}', $sPass, $template);

            $infoAgency = $this->agencyTable->getData($infoCardPartner['agency_followup']);
            if (isset($infoAgency['id'])) {
                $template = str_replace('{{saleName}}', $infoAgency['fullname'], $template);
                $template = str_replace('{{saleEmail}}', $infoAgency['email'], $template);
                $template = str_replace('{{salePhone}}', $infoAgency['phone'], $template);
            } else {
                $template = str_replace('{{saleName}}', '', $template);
                $template = str_replace('{{saleEmail}}', '', $template);
                $template = str_replace('{{salePhone}}', '', $template);
            }

            $oSendMailer = new SendMailer();
            $oSendMailer->setTitle('CHÀO MỪNG BẠN ĐẾN VỚI ECARD');
            $oSendMailer->setMailTo($infoCardPartner['email']);
            $oSendMailer->setBody($template);
            $oSendMailer->send();
        }
    }
};