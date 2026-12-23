<?php
namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Account\Model\RoleTable;
use Laminas\View\Model\ViewModel;
use Account\Form\RoleForm;

class RoleController extends AbstractActionController
{
    private $roleTable;
    
    public function __construct(RoleTable $roleTable)
    {
        $this->roleTable = $roleTable;
    }
    
    public function indexAction()
    {
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id
        );
        
        $aPaginator = $this->roleTable->getList($aFilter);
        
        $optionYesNo    = $this->CommonOption()->optionYesNo();
        $optionPrivacy  = $this->optionPrivacy();
        $optionLevel    = $this->optionLevel();
        
        return new ViewModel([
            'aPaginator'            => $aPaginator,     
            'optionYesNo'           => $optionYesNo,
            'optionPrivacy'         => $optionPrivacy,
            'optionLevel'           => $optionLevel,
        ]);
    }
    
    public function addAction()
    {
        $oForm = new RoleForm();
        
        $optionPrivacy = $this->optionPrivacy();
        $oForm->get('privacy')->setValueOptions($optionPrivacy);
        
        $optionLevel = $this->optionLevel();
        $oForm->get('level')->setValueOptions($optionLevel);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['created_by']            = $this->CurrentAccount()->id;
                
                unset($aData['csrf']);
                
                $this->roleTable->add($aData);
                return $this->redirect()->toRoute('account/role');
                
            }
        }
        
        return new ViewModel([
            'oForm'            => $oForm,
        ]);
    }
    
    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        $infoData = $this->roleTable->getData($id);
        if ( !isset($infoData['id']) ) {
            $this->getResponse()->setStatusCode(404);
            return;
        }
        
        $oForm = new RoleForm();
        
        $optionPrivacy = $this->optionPrivacy();
        $oForm->get('privacy')->setValueOptions($optionPrivacy);
        
        $optionLevel = $this->optionLevel();
        $oForm->get('level')->setValueOptions($optionLevel);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['modified_by'] = $this->CurrentAccount()->id;
                $aData['modified_at'] = date('Y-m-d H:i:s');
                
                unset($aData['csrf']);
                
                $this->roleTable->update($id, $aData);
                return $this->redirect()->toRoute('account/role');
                
            }
        }
        
        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'infoData'              => $infoData,
        ]);
    }
    
    protected function optionPrivacy()
    {
        return array(
            '0' => 'Xem dữ liệu tất cả',
            '1' => 'Xem dữ liệu cá nhân',
        );
    }
    
    protected function optionLevel()
    {
        $aResult = array(
            '0' => 'Normal',
            '1' => 'Admin',
            '2' => 'Văn phòng HO',
        );
        
        return $aResult;
    }
}

