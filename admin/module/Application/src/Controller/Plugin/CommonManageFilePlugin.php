<?php
namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Setting\Model\AttachedFileTable;
use Application\Service\FtpClient;

class CommonManageFilePlugin extends AbstractPlugin
{
    
    private $aGlobalConfig;
    private $attachedFileTable;
    
    public function __construct($aGlobalConfig, AttachedFileTable $attachedFileTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->attachedFileTable        = $attachedFileTable;
    }
    
    public function save($infoAccount, $aFilter)
    {
        $aData = array(
            'company_id'        => $infoAccount['company_id'],
            'province_id'       => $infoAccount['province_id'],
            'created_by'        => $infoAccount['id'],
            'status'            => isset($aFilter['status']) ? trim($aFilter['status']) : 1,
            'caption'           => isset($aFilter['caption']) ? trim($aFilter['caption']) : '',
            'source'            => $aFilter['source'],
            'type'              => $aFilter['type'],
            'size'              => $aFilter['size'],
            'object_id'         => $aFilter['object_id'],
            'object_table'      => $aFilter['object_table'],
            'session_id'        => session_id(),
        );
        
        $id = $this->attachedFileTable->add($aData);
        return $id;
    }
    
    public function saveMulti($infoAccount, $aFilter)
    {
        $aData = array(
            'company_id'        => $infoAccount['company_id'],
            'province_id'       => $infoAccount['province_id'],
            'created_by'        => $infoAccount['id'],
            'object_id'         => $aFilter['object_id'],
            'object_table'      => $aFilter['object_table'],
            'session_id'        => session_id(),
        );
        
        $this->attachedFileTable->updateMulti($aData);
    }
    
    public function copyFile($srcFile)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $sRequestUri = '/file/' . date("Y") .'/'. date("m");
        
        $sFileName = basename($srcFile);
        $sResult = $sRequestUri .'/'. $sFileName;
        
        $srcFile = realpath($srcFile);
        if ( file_exists($srcFile) ) {
            if ( $aConfig['envi'] == 'online' ) {
                $oFtpClient = new FtpClient();
                $oFtpClient->connect($aConfig['host']);
                $oFtpClient->login($aConfig['user'], $aConfig['pass']);
                
                $oFtpClient->mkdir($sRequestUri, true);
                $oFtpClient->putFromPathV2($sRequestUri, $srcFile);
                
            }
            else {
                $sPath = $_SERVER['DOCUMENT_ROOT'] . $sRequestUri;
                if (!is_dir($sPath)) {
                    @mkdir($sPath, 0777, true);
                }
                
                $dstFile = $sPath .'/'. $sFileName;
                if ( copy($srcFile, $dstFile) ) {
                    $sResult = $sRequestUri .'/'. $sFileName;
                }
            }
            
            @unlink($srcFile);
        }
        
        return $sResult;
        
    }
}

