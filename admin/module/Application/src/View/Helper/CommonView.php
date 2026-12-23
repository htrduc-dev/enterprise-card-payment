<?php
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Setting\Model\AttachedFileTable;

use function json_encode;
use Laminas\Session\Container;
use Account\Model\RoleFunctionTable;


class CommonView extends AbstractHelper
{
    private $aGlobalConfig;
    private $attachedFileTable;
    private $roleFunctionTable;
    
    private $cryptMethod        = 'AES-256-CBC';
    private $cryptKey           = 'change-me';
    private $cryptOptions       = 0;
    private $cryptIV            = '0000000000000000';
    
    public function __construct($aGlobalConfig, AttachedFileTable $attachedFileTable, RoleFunctionTable $roleFunctionTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->attachedFileTable        = $attachedFileTable;
        $this->roleFunctionTable        = $roleFunctionTable;
    }
    
    public function showImageV2($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $aConfig = $this->aGlobalConfig['img_static'];
            $sResult = '<img src="'. $aConfig['url'] . $str .'"/>';
        }
        return $sResult;
    }
    
    public function showImage($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $sResult = '<img src="/uploads'. $str .'"/>';
        }
        return $sResult;
    }
    
    public function showThumbImage($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $sResult = '<img src="'.  $str .'" style="max-height: 45px;"/>';
        }
        return $sResult;
    }
    
    public function showImageRow($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $sResult = '<img src="/uploads'. $str .'" style="max-height: 30px;"/>';
        }
        return $sResult;
    }
    
    public function showImageRowV2($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $aConfig = $this->aGlobalConfig['img_static'];
            $sResult = '<img src="'. $aConfig['url'] . $str .'" style="max-height: 30px;"/>';
        }
        return $sResult;
    }
    
    public function showImageForm($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            //$sResult =  STATIC_URL . $str;
            $sResult = '<img src="/uploads'. $str .'" style="max-height: 50px;"/>';
        }
        return $sResult;
    }
    
    public function showImageFormV2($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $aConfig = $this->aGlobalConfig['img_static'];
            $sResult = '<img src="'. $aConfig['url'] . $str .'" style="max-height: 50px;"/>';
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
            'province_id'       => isset($aData['province_id']) ? (int)$aData['province_id'] : 0,
            'expired_at'        => $iExpired
        );
        
        $sJsonEncode = json_encode($aEncrypt);
        $sResult = openssl_encrypt($sJsonEncode, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        $sResult = urlencode($sResult);
        return trim($sResult);
    }
    
    public function enSessionUpload($iAccountId, $iObjectId, $sObjectTable)
    {
        
        
        //Csrf::class
        // use Laminas\Form\Element\Csrf;
        
        $oCurrentDateTime = new \Datetime();
        $interval = new \DateInterval('PT10M');
        $oCurrentDateTime->add($interval);
        $iExpired = $oCurrentDateTime->getTimestamp();
        
        $aEncrypt = array(
            'account_id'    => $iAccountId,
            'object_id'     => $iObjectId,
            'object_table'  => $sObjectTable,
            'expired_at'    => $iExpired,
            'uniqid'        => uniqid(),
        );
        
        $sJsonEncode = json_encode($aEncrypt);
        $sResult = openssl_encrypt($sJsonEncode, $this->cryptMethod, $this->cryptKey, $this->cryptOptions, $this->cryptIV);
        $sResult = base64_encode($sResult);
        $sResult = urlencode($sResult);
        
        $oSessionContainerUpload = new Container('SessionUpload');
        $oSessionContainerUpload->csrfToken = $sResult;
        
        return trim($sResult);
    }
    
    public function showAttachedFileV1($aFilter)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $aDataSet = $this->attachedFileTable->getListV2($aFilter);
        
        $i = 1;
        $sResult = '';
        foreach ($aDataSet as $item) {
            if ( $aConfig['envi'] == 'online' ) {
                $sUrl = $aConfig['url'] . $item->source;
            }
            else {
                $sUrl = $item->source;
            }
            
            if ( !empty($sResult) ) {
                $sResult .= '<br><a href="'. $sUrl .'" target="_blank">File '. $i .'</a>';
                
            }
            else {
                $sResult = '<a href="'. $sUrl .'" target="_blank">File '. $i .'</a>';
            }
            $i++;
        }
        
        return $sResult;
    }
    
    public function showAttachedFileV2($aFilter)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $aDataSet = $this->attachedFileTable->getListV2($aFilter);
        
        $i = 1;
        $sResult = '';
        foreach ($aDataSet as $item) {
            if ( $aConfig['envi'] == 'online' ) {
                $sUrl = $aConfig['url'] . $item->source;
            }
            else {
                $sUrl = $item->source;
            }
            
            if ( !empty($sResult) ) {
                $sResult .= '<br>';
                $sResult .= '<i class="fa fa-arrow-right"></i> ';
                $sResult .= '<a href="'. $sUrl .'" target="_blank">'. basename($item->source) .'</a>';
                
            }
            else {
                $sResult = '<i class="fa fa-arrow-right"></i> ';
                $sResult .= '<a href="'. $sUrl .'" target="_blank">'. basename($item->source) .'</a>';
            }
            $i++;
        }
        
        return $sResult;
    }
    
    public function optionPaging()
    {
        return array(
            '10' => '10',
            '20' => '20',
            '30' => '30',
            '50' => '50',
            '100' => '100',
        );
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
    
    public function showFunction($infoAccount, $iFunctionId)
    {
        $bResult = false;
        if ( $infoAccount['super_admin'] == 1 ) {
            $bResult = true;
        }
        else {
            
            $aFilterRoleFunction = array(
                'company_id'        => $infoAccount['company_id'],
                'role_id'           => $infoAccount['role_id'],
                'function_id'       => $iFunctionId,
            );
            $infoRoleFunction = $this->roleFunctionTable->getDataV2($aFilterRoleFunction);
            if ( isset($infoRoleFunction->id) ) {
                $bResult = true;
            }
            
        }
        
        return $bResult;
    }
}

