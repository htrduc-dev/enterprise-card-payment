<?php
namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Setting\Model\MerchantTable;
use Setting\Form\MerchantForm;

class MerchantController extends AbstractActionController
{
    private $merchantTable;
    
    public function __construct(MerchantTable $merchantTable)
    {
        $this->merchantTable = $merchantTable;
    }
    
    public function indexAction()
    {
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id
        );
        
        $aResult = $this->merchantTable->getList($aFilter);
        
        return new ViewModel([
            'aResult'            => $aResult,
        ]);
    }
    
    public function addAction()
    {
        $infoData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $oForm = new MerchantForm($this->merchantTable, $infoData);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;
                
                
                unset($aData['csrf']);
                
                $id = $this->merchantTable->add($aData);
                if ( $id > 0 ) {
                    $sCode = $this->generateCode();
                    $sKey = $this->generatePrivateKey($sCode);
                    
                    $aDataUpdate = array(
                        'merchant_code'     => $sCode,
                        'merchant_key'      => $sKey
                    );
                    $this->merchantTable->update($id, $aDataUpdate);
                }
                
                return $this->redirect()->toRoute('setting/merchant');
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
            'company_id' => $this->CurrentAccount()->company_id,
            'merchant_id' => $id
        );
        $infoData = $this->merchantTable->getDataV2($aFilter);
        if ( !isset($infoData['id']) ) {
            return $this->redirect()->toRoute('setting/merchant');
            exit();
        }
        
        $oForm = new MerchantForm($this->merchantTable, $infoData);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['modified_at'] = date('Y-m-d H:i:s');
                $aData['modified_by'] = $this->CurrentAccount()->id;
                
                unset($aData['csrf']);
                $this->merchantTable->update($id, $aData);
                return $this->redirect()->toRoute('setting/merchant');
                
            }
        }
        
        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'infoData'              => $infoData,
        ]);
    }
    
    protected function generateCode($iLimit = 0)
    {
        $aCharacters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $iLength = strlen($aCharacters);
        
        $sResult = '';
        for ($i = 0; $i < 10; $i++) {
            $sResult .= $aCharacters[mt_rand(0, $iLength - 1)];
        }
        
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'merchant_code'     => $sResult
        );
        $infoData = $this->merchantTable->checkExistCode($aFilter);
        if ( isset($infoData['id']) && $iLimit < 10 ) {
            $iLimit++;
            $this->generateCode($iLimit);
        }
        
        return $sResult;
    }
    
    protected function generatePrivateKey($sCode)
    {
        $sData = $sCode .'-'. mt_rand(1000, 9999);
        return md5($sData);
    }
}

