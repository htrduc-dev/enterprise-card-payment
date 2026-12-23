<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerFileTable;
use Application\Service\FtpClient;
use CardPartner\Form\CPFileForm;
use CardPartner\Model\CardPartnerContractTable;

class CPFileController extends AbstractActionController
{
    private $aGlobalConfig;
    private $cardPartnerTable;
    private $cpContractTable;
    private $cpFileTable;
    
    public function __construct($aGlobalConfig, CardPartnerTable $cardPartnerTable, CardPartnerContractTable $cpContractTable, CardPartnerFileTable $cpFileTable)
    {
        $this->aGlobalConfig        = $aGlobalConfig;
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->cpContractTable      = $cpContractTable;
        $this->cpFileTable          = $cpFileTable;
    }
    
    public function indexAction()
    {
        
        $oForm = new CPFileForm();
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
                
                if ( !empty($aData['cp_file']['tmp_name']) ) {
                    $srcFile = $aData['cp_file']['tmp_name'];
                    $aData['cp_file_type']      = $aData['cp_file']['type'];
                    $aData['cp_size']           = $aData['cp_file']['size'];
                    $aData['cp_file']           = $this->copyFile($srcFile);
                }
                else {
                    unset($aData['cp_file']);
                }
                
                unset($aData['csrf']);
                
                $id = $this->cpFileTable->add($aData);
                
                $sUrl = '/card-partner/cp-file';
                $sUrl = $sUrl .'?card_partner_id='. $aData['card_partner_id'];
                if ( isset($aData['contract_id']) && $aData['contract_id'] > 0 ) {
                    $sUrl = $sUrl .'?contract_id='. $aData['contract_id'];
                }
                
                return $this->redirect()->toUrl($sUrl);
            }
        }
        
        
        
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'contract_id'           => $this->params()->fromQuery('contract_id', 0),  
        );
        
        $iLimit = 50;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cpFileTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $infoCardPartner = array();
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }
        
        if ( !isset($infoCardPartner['id']) ) {
            return $this->redirect()->toRoute('card-partner/cpcommon');
            exit();
        }
        
        $infoContract = array();
        if ( (int)$aFilter['contract_id'] > 0 ) {
            $infoContract = $this->cpContractTable->getData($aFilter['contract_id']);            
        }
        
        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('card_partner_id')->setValue($aFilter['card_partner_id']);
        $oForm->get('contract_id')->setValue($aFilter['contract_id']);
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'infoCardPartner'           => $infoCardPartner,
            'infoContract'              => $infoContract,
            'optionCardPartner'         => $optionCardPartner,
            'optionStatus'              => $optionStatus,
            'oForm'                     => $oForm,
            'aConfig'                   => $this->aGlobalConfig['img_static'],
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
                $infoData = $this->cpFileTable->getDataV2($aFilter);
                
                if ( isset($infoData['id']) ) {
                    if ( $infoData['status'] == 1 ) {
                        $this->cpFileTable->update($id, ['status' => 0]);
                    }
                    else {
                        $this->cpFileTable->update($id, ['status' => 1]);
                    }
                }
            }
            echo $id;
        }
        exit();
    }
    
    protected function copyFile($srcFile)
    {
        $aConfig = $this->aGlobalConfig['img_static'];
        $sRequestUri = '/cp-file/' . date("Y") .'/'. date("m");
        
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
                
                @unlink($sDestinationFilename);
            }
            @unlink($srcFile);
        }
        
        return $sResult;
        
    }
}

