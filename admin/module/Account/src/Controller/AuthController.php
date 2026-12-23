<?php
namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Account\Model\AgencyTable;
use Account\Service\AuthManager;
use Laminas\Authentication\Result;
use Laminas\View\Model\ViewModel;
use Account\Form\LoginForm;
use Account\Form\ChangePassForm;
use Laminas\Crypt\Password\Bcrypt;

class AuthController extends AbstractActionController
{
    private $aGlobalConfig;
    private $agencyTable;
    private $authManager;
    
    
    public function __construct($aGlobalConfig, AgencyTable $agencyTable, AuthManager $authManager)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->agencyTable              = $agencyTable;
        $this->authManager              = $authManager;
    }
    
    public function loginAction()
    {
        $isLoginError = false;
        $oForm = new LoginForm();
        
        if ( $this->getRequest()->isPost() ) {
            $aData = $this->params()->fromPost();
            $oForm->setData($aData);
            
            if($oForm->isValid()) {
                
                $aData = $oForm->getData();
                
                // Perform login attempt.
                $result = $this->authManager->login($aData['username'], $aData['password'], $aData['remember_me']);
                
                // Check result.
                if ($result->getCode() == Result::SUCCESS) {
                    return $this->redirect()->toRoute('home');
                }
                else {
                    $isLoginError = true;
                }
            }
            else {
                //$aError = $oForm->getMessages();
                $isLoginError = true;
            }
            
        }
        
        $iCheckLogin = $this->authManager->checkLogin();
        if ( $iCheckLogin == AuthManager::ACCESS_GRANTED ) {
            return $this->redirect()->toRoute('home');
        }
        
        
        $oViewModel = new ViewModel();
        $oViewModel->setVariables(array(
            'oForm'             => $oForm,
            'isLoginError'      => $isLoginError,
        ));
        $oViewModel->setTerminal(true);
        return $oViewModel;
    }
    
    public function logoutAction()
    {
        $this->authManager->logout();
        return $this->redirect()->toRoute('login');
    }
    
    public function notAuthorizedAction()
    {
        
    }
    
    public function notFoundAction()
    {
        $iCheckLogin = $this->authManager->checkLogin();
        if ( $iCheckLogin != AuthManager::ACCESS_GRANTED ) {
            $oViewModel = new ViewModel();
            $oViewModel->setTerminal(true);
            return $oViewModel;
        }
    }
    
    public function changePasswordAction()
    {
        $oForm = new ChangePassForm();
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $oBcrypt = new Bcrypt();
                $passwordHash = $this->CurrentAccount()->password;
                
                if ( $oBcrypt->verify($aData['old_password'], $passwordHash) ) {
                    $id = (int)$this->CurrentAccount()->id;
                    if ( $id > 0 ) {
                        $aDataUpdate = array(
                            'password' => $oBcrypt->create($aData['new_password'])
                        );
                        $this->agencyTable->update($id, $aDataUpdate);
                    }
                    $this->flashMessenger()->addSuccessMessage('Thay đổi mật khẩu thành công.');
                }
                else {
                    $this->flashMessenger()->addErrorMessage('Mật khẩu cũ không đúng.');
                }
                return $this->redirect()->toRoute('change-password');
            }
        }
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
}

