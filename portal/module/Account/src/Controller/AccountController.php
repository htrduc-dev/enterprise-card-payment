<?php
namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Account\Model\CardPartnerTable;
use Account\Form\ChangePassForm;
use Laminas\Crypt\Password\Bcrypt;

class AccountController extends AbstractActionController
{
    private $cardPartnerTable;
   
    
    public function __construct(CardPartnerTable $cardPartnerTable) 
    {
        $this->cardPartnerTable                 = $cardPartnerTable;
    }
   
    
    public function changePasswordAction()
    {
        
        $oForm = new ChangePassForm();
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                
                $oBcrypt = new Bcrypt();
                $passwordHash = $this->CurrentAccount()->partner_pass;
                
                if ($aData['old_password'] == $aData['new_password']) {
                    $this->flashMessenger()->addErrorMessage('Mật khẩu mới giống với mật khẩu hiện tại , vui lòng nhập mật khẩu khác.');
                } 
                else {
                    if ($oBcrypt->verify($aData['old_password'], $passwordHash)) {
                        $id = (int)$this->CurrentAccount()->id;
                        if ($id > 0) {
                            $aDataUpdate = array(
                                'partner_pass' => $oBcrypt->create($aData['new_password'])
                            );
                            $this->cardPartnerTable->update($id, $aDataUpdate);
                        }
                        $this->flashMessenger()->addSuccessMessage('Thay đổi mật khẩu thành công.');
                    } else {
                        $this->flashMessenger()->addErrorMessage('Mật khẩu cũ không đúng.');
                    }
                }
                return $this->redirect()->toUrl('/account/change-password');
            }
        }
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
}

