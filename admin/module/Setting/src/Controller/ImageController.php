<?php
namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Setting\Model\ImageTable;
use Setting\Form\ImageForm;
use Application\Service\FtpClient;

class ImageController extends AbstractActionController
{
    private $aGlobalConfig;
    private $imageTable;
    
    public function __construct($aGlobalConfig, ImageTable $imageTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->imageTable               = $imageTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id
        );
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->imageTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionType         = $this->optionType();
        $optionStatus       = $this->CommonOption()->optionStatus();
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionType'                => $optionType,
            'optionStatus'              => $optionStatus,
        ]);
    }
    
    public function addAction()
    {
        $oForm = new ImageForm();
        
        $optionType = $this->optionType();
        $oForm->get('type')->setValueOptions($optionType);
        
        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                
                if ( !empty($aData['picture']['tmp_name']) ) {
                    $srcFile = $aData['picture']['tmp_name'];
                    $aData['picture'] = $this->copyImage($srcFile);
                }
                else {
                    unset($aData['picture']);
                }
                
                unset($aData['csrf']);
                
                $id = $this->imageTable->add($aData);
                return $this->redirect()->toRoute('setting/image');
            }
            else {
                /*
                $aError = $oForm->getMessages();
                
                echo "<pre>";
                print_r($aError);
                echo "</pre>";
                */
            }
        }
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
    
    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'data_id'       => $id
        );
        $infoData = $this->imageTable->getDataV2($aFilter);
        if ( !isset($infoData['id']) ) {
            return $this->redirect()->toRoute('setting/image');
            exit();
        }
        
        $oForm = new ImageForm('update');
        
        $optionType = $this->optionType();
        $oForm->get('type')->setValueOptions($optionType);
        
        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['modified_at'] = date('Y-m-d H:i:s');
                $aData['modified_by'] = $this->CurrentAccount()->id;
                
                if ( !empty($aData['picture']['tmp_name']) ) {
                    $srcFile = $aData['picture']['tmp_name'];
                    $aData['picture'] = $this->copyImage($srcFile);
                }
                else {
                    unset($aData['picture']);
                }
                
                unset($aData['csrf']);
                $this->imageTable->update($id, $aData);
                return $this->redirect()->toRoute('setting/image');
                
            }
        }
        
        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'infoData'              => $infoData,
        ]);
    }
    
    public function updateStatusAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData = $oRequest->getPost()->toArray();
            $id = isset($aData['id']) ? $aData['id'] : 0;
            
            if ($id > 0) {
                $aFilter = array(
                    'company_id'    => $this->CurrentAccount()->company_id,
                    'data_id'       => $id
                );
                $infoData = $this->imageTable->getDataV2($aFilter);
                
                if ( isset($infoData['id']) ) {
                    if ( $infoData['status'] == 1 ) {
                        $this->imageTable->update($id, ['status' => 0]);
                    }
                    else {
                        $this->imageTable->update($id, ['status' => 1]);
                    }
                }
            }
            echo $id;
        }
        exit();
    }
    
    protected function optionType()
    {
        return array(
            '1' => 'Portal - trang chủ',
        );
    }
    
    protected function copyImage($srcFile)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $sRequestUri = '/img/' . date("Y") .'/'. date("m");
        
        $sFileName = basename($srcFile);
        $sResult = $sRequestUri .'/'. $sFileName;
        
        $sPath = $_SERVER['DOCUMENT_ROOT'] . $sRequestUri;
        if (!is_dir($sPath)) {
            @mkdir($sPath, 0777, true);
        }
        
        $sDestinationFilename = $sPath .'/'. $sFileName;
        if ( copy($srcFile, $sDestinationFilename) ) {
            if ( file_exists($sDestinationFilename) && $aConfig['envi'] == 'online' ) {
                $oFtpClient = new FtpClient();
                $oFtpClient->connect($aConfig['host']);
                $oFtpClient->login($aConfig['user'], $aConfig['pass']);
                
                $oFtpClient->mkdir($sRequestUri, true);
                $oFtpClient->putFromPathV2($sRequestUri, $sDestinationFilename);
            }
            
            @unlink($srcFile);
            @unlink($sDestinationFilename);
        }
        
        return $sResult;
        
    }
    
}

