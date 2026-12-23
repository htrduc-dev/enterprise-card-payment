<?php
namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Setting\Model\DiscountTable;
use Laminas\View\Model\ViewModel;
use Setting\Form\DiscountForm;

class DiscountController extends AbstractActionController
{
    private $discountTable;
    
    public function __construct(DiscountTable $discountTable)
    {
        $this->discountTable = $discountTable;
    }
    
    public function indexAction()
    {
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id
        );
        
        $aResult = $this->discountTable->getList($aFilter);
        $optionStatus       = $this->CommonOption()->optionStatus();
        
        return new ViewModel([
            'aResult'            => $aResult,
            'optionType'         => $this->optionLocalType(),
            'optionStatus'       => $optionStatus,
        ]);
    }
    
    public function addAction()
    {
        $oForm = new DiscountForm();
        
        $optionType = $this->optionLocalType();
        $oForm->get('type')->setValueOptions($optionType);
        
        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;
                
                unset($aData['csrf']);
                
                $this->discountTable->add($aData);
                return $this->redirect()->toRoute('setting/discount');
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
            'discount_id' => $id
        );
        $infoData = $this->discountTable->getDataV2($aFilter);
        if ( !isset($infoData['id']) ) {
            return $this->redirect()->toRoute('setting/discount');
            exit();
        }
        
        $oForm = new DiscountForm();
        
        $optionType = $this->optionLocalType();
        $oForm->get('type')->setValueOptions($optionType);
        
        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['modified_at'] = date('Y-m-d H:i:s');
                $aData['modified_by'] = $this->CurrentAccount()->id;
                
                unset($aData['csrf']);
                $this->discountTable->update($id, $aData);
                return $this->redirect()->toRoute('setting/discount');
                
            }
        }
        
        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'infoData'              => $infoData,
        ]);
    }
    
    public function optionLocalType()
    {
        return array(
            '1' => 'Khung lũy tiến',
            '2' => 'Khung trực tiếp',
            '3' => 'Khung đặc biệt',
        );
    }
}

