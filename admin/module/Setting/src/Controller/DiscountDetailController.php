<?php
namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Setting\Model\DiscountTable;
use Setting\Model\DiscountDetailTable;
use Laminas\View\Model\ViewModel;
use Setting\Form\DiscountDetailForm;

class DiscountDetailController extends AbstractActionController
{
    private $discountTable;
    private $discountDetailTable;
    
    public function __construct(DiscountTable $discountTable, DiscountDetailTable $discountDetailTable)
    {
        $this->discountTable = $discountTable;
        $this->discountDetailTable = $discountDetailTable;
    }
    
    public function indexAction()
    {
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'discount_id'       => $this->params()->fromQuery('discount_id')
        );
        
        $aResult = $this->discountDetailTable->getList($aFilter);
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'        => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $optionStatus       = $this->CommonOption()->optionStatus();
        
        return new ViewModel([
            'aFilter'            => $aFilter,
            'aResult'            => $aResult,
            'optionDiscount'     => $optionDiscount,
            'optionType'         => $this->optionLocalType(),
            'optionStatus'       => $optionStatus,
        ]);
    }
    
    public function addAction()
    {
        $oForm = new DiscountDetailForm();
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'        => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $oForm->get('discount_id')->setValueOptions($optionDiscount);
        
        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $iDiscountId = $aPostData['discount_id'];
                $infoDiscount = $this->discountTable->getData($iDiscountId);
                
                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $infoDiscount->company_id;
                $aData['province_id']           = $infoDiscount->province_id;
                
                unset($aData['csrf']);
                
                $this->discountDetailTable->add($aData);
                return $this->redirect()->toUrl('/setting/discount-detail?discount_id='. $iDiscountId);
            }
        }
        
        $iDiscountId = (int)$this->params()->fromQuery('discount_id', 0);
        $oForm->get('discount_id')->setValue($iDiscountId);
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
    
    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id,
            'discount_detail_id' => $id
        );
        $infoData = $this->discountDetailTable->getDataV2($aFilter);
        if ( !isset($infoData['id']) ) {
            return $this->redirect()->toRoute('/setting/discount-detail');
            exit();
        }
        
        $oForm = new DiscountDetailForm();
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'        => $this->CurrentAccount()->province_id,
        );
        $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);
        $oForm->get('discount_id')->setValueOptions($optionDiscount);
        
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
                $this->discountDetailTable->update($id, $aData);
                return $this->redirect()->toUrl('/setting/discount-detail?discount_id='. $aData['discount_id']);
                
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

