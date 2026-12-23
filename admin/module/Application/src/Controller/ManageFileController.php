<?php
namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Setting\Model\AttachedFileTable;
use Laminas\View\Model\ViewModel;
use Laminas\InputFilter\FileInput;
use Laminas\Filter;
use Laminas\InputFilter\InputFilter;
use Laminas\Session\Container;


class ManageFileController extends AbstractActionController
{
    private $aGlobalConfig;
    private $attachedFileTable;
    
    public function __construct($aGlobalConfig, AttachedFileTable $attachedFileTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->attachedFileTable        = $attachedFileTable;
    }

    
    public function loadAction()
    {
        $aFilter = array(
            'object_id'             => $this->params()->fromQuery('object_id'),
            'object_table'          => $this->params()->fromQuery('object_table'),
        );
        
        $infoAccount = $this->CurrentAccount();
        $aResult = $this->attachedFileTable->getList($infoAccount, $aFilter);
        
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'aResult'                   => $aResult,
            'aConfig'                   => $this->aGlobalConfig['img_static'],
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }
    
    public function loadItemAction()
    {
        $iDataId = $this->params()->fromQuery('data_id', 0);
        $infoData = $this->attachedFileTable->getData($iDataId);
        
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoData'          => $infoData,
            'aConfig'           => $this->aGlobalConfig['img_static'],
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }
    
    public function deleteAction()
    {
        $infoAccount    = $this->CurrentAccount();
        $sTokenData     = $this->params()->fromQuery('token_data');
        $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
        $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $infoAccount);
        if ( !$bolPermission ) {
            echo -1; exit();
        }
        
        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        if ( $id > 0 ) {
            $aDataUpdate = array(
                'is_deleted'        => 1,
                'deleted_at'        => date('Y-m-d H:i:s'),
                'deleted_by'        => $infoAccount->id,
            );
            $this->attachedFileTable->update($id, $aDataUpdate);
        }
        echo $id;
        exit();
    }
    
    public function uploadAction()
    {
        //ini_set('upload_max_filesize', '8M');
        
        $fileInput = new FileInput('attached_file');
        $fileInput->getValidatorChain()
            ->attachByName('fileSize',      ['max' => '8MB'])
            ->attachByName('fileExtension', ['extension' => 'jpg, jpeg, png, gif, pdf, doc, docx'])
            ->attachByName('fileMimeType',  ['mimeType' => 'image/png, image/x-png, image/jpeg, image/gif, application/pdf, application/vnd.ms-office, application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
        
        
        $fileInput
            ->getFilterChain()
            ->attach(new Filter\File\RenameUpload([
                'target'                => './data/tmpuploads/fi',
                'randomize'             => true,
                'useUploadExtension'    => true,
        ]));
            
            
        
        $oRequest  = $this->getRequest();
        $aPostData = array_merge_recursive(
            $oRequest->getPost()->toArray(),
            $oRequest->getFiles()->toArray()
        );
        
        //- check Crsf Token
        $aValidResult = $this->checkCrsfToken($aPostData);
        if ( $aValidResult['result'] != 0 ) {
            $aResult = array(
                'result'    => $aValidResult['result'],
                'data'      => $aValidResult['message']
            );
            echo json_encode($aResult);
            exit();
        }
        
        $inputFilter = new InputFilter();
        $inputFilter->add($fileInput);
        $inputFilter->setData($aPostData);
        
        $aResult = array();
        if ( $inputFilter->isValid() ) {           
            $aData = $inputFilter->getValues();   
            if ( !empty($aData['attached_file']['tmp_name']) ) {
                $srcFile = $aData['attached_file']['tmp_name'];
                $aDataFile = array(
                    'type'          => $aData['attached_file']['type'],
                    'size'          => $aData['attached_file']['size'],
                );
                $aDataFile['source']            = $this->CommonManageFile()->copyFile($srcFile);
                $aDataFile['object_id']         = isset($aPostData['object_id']) ? (int)$aPostData['object_id'] : 0;
                $aDataFile['object_table']      = isset($aPostData['object_table']) ? trim($aPostData['object_table']) : '';
                
                $id = $this->CommonManageFile()->save($this->CurrentAccount(), $aDataFile);
            }
            
            $aResult = array(
                'result'    => 0,
                'data'      => $id
            );
            echo json_encode($aResult);
        } 
        else {
            $sError = '';
            foreach ($inputFilter->getInvalidInput() as $error) {
                $item = $error->getMessages();
                foreach ($item as $val) {
                    if ( !empty($sError) ) {
                        $sError = $sError ."<br>". $val;
                    }
                    else {
                        $sError = $val;
                    }
                }
            }
            
            $aResult = array(
                'result'    => 1,
                'data'      => $sError
            );
            echo json_encode($aResult);
        }
                
        exit();
    }
    
    protected function checkCrsfToken($aPostData)
    {
        $aResult = [
            'result'    => 0,
            'message'   => 'OK',
            'data'      => []
        ];
        $infoAccount = $this->CurrentAccount();
        $oSessionContainerUpload = new Container('SessionUpload');
        $sCsrfToken = $oSessionContainerUpload->csrfToken;
        
        if ( !empty($sCsrfToken) && $sCsrfToken == $aPostData['csrf_token'] ) {
            $aResponse = $this->CommonFunction()->deSessionUpload($sCsrfToken);
            if ( isset($aResponse['object_id']) ) {
                $aResult['data'] = $aResponse;
                $oCurrentDateTime = new \Datetime();
                $iExpired = $oCurrentDateTime->getTimestamp();
                
                if ( $aResponse['account_id'] != $infoAccount['id'] ) {
                    $aResult['result']      = 11;
                    $aResult['message']     = 'Quyền thực thi bị từ chối';
                }
                elseif ( $aResponse['expired_at'] < $iExpired ) {
                    $aResult['result']      = 12;
                    $aResult['message']     = 'Thời gian thực thi hết hiệu lực';
                }
                elseif ( $aResponse['object_id'] != $aPostData['object_id'] ) {
                    $aResult['result']      = 13;
                    $aResult['message']     = 'Dữ liệu không hợp lệ';
                }
                elseif ( $aResponse['object_table'] != $aPostData['object_table'] ) {
                    $aResult['result']      = 14;
                    $aResult['message']     = 'Dữ liệu không hợp lệ';
                }
            }
            else {
                $aResult['result']      = 15;
                $aResult['message']     = 'Quyền thực thi bị từ chối';
            }
        }
        else {
            $aResult['result']      = 16;
            $aResult['message']     = 'Quyền thực thi bị từ chối';
        }
        
        return $aResult;
    }
}

