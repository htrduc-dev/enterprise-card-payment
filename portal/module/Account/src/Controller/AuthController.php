<?php

namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\Authentication\Result;
use Laminas\View\Model\ViewModel;
use Laminas\Crypt\Password\Bcrypt;

use Account\Service\AuthManager;

use Account\Form\LoginForm;
use Account\Form\ChangePassForm;
use Account\Form\ForgetPasswordForm;
use Account\Form\RecoverPassForm;

use Account\Model\CardPartnerTable;
use Application\Service\SendMailer;
use Exception;

use function Complex\add;

class AuthController extends AbstractActionController
{
    private $partnerTable;
    private $authManager;

    public function __construct(CardPartnerTable $partnerTable, AuthManager $authManager)
    {
        $this->partnerTable = $partnerTable;
        $this->authManager = $authManager;
    }

    public function loginAction()
    {
        $sMessages = '';
        $oForm = new LoginForm();

        if ($this->getRequest()->isPost()) {
            $aData = $this->params()->fromPost();
            $oForm->setData($aData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                // Perform login attempt.
                $oResLogin = $this->authManager->login($aData['username'], $aData['password'], $aData['remember_me']);

                // Check result.
                if ($oResLogin->getCode() == Result::SUCCESS) {
                    return $this->redirect()->toUrl('/');
                }

                $aMessageLogin = $oResLogin->getMessages();
                $sMessages = isset($aMessageLogin[0]) ? $aMessageLogin[0] : '';
            }
        }

        $iCheckLogin = $this->authManager->checkLogin();
        if ($iCheckLogin == AuthManager::ACCESS_GRANTED) {
            return $this->redirect()->toUrl('/');
        }

        $oViewModel = new ViewModel();
        $oViewModel->setVariables(array(
            'oForm'             => $oForm,
            'sMessages'         => $sMessages,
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

    public function forgetPasswordAction()
    {
        $sCaptchaPath = $_SERVER['DOCUMENT_ROOT'] . '/img/captcha';
        if (!is_dir($sCaptchaPath)) {
            mkdir($sCaptchaPath, 0777, true);
        }

        $aMessages = array('error' => true, 'message' => '', 'hide' => 0);
        $oForm = new ForgetPasswordForm();

        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            if (empty($aPostData['username'])) {
                $aMessages['message'] = 'Vui lòng nhập thông tin.';
            }
            $oForm->setData($aPostData);
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $userData = $this->partnerTable->findUserForgetPass($aData['username']);
                if (empty($userData)) {
                    $aMessages['message'] = 'Tài khoản không tồn tại.';
                } else if (empty($userData['email'])) {
                    $aMessages['message'] = 'Tài khoản chưa đăng ký email.';
                }
                else {
                    $iTimeOld       = time() + 60 * 30;
                    $id             = $userData['id'];
                    $sUserName      = $userData['partner_username'];
                    $sPartnerPass   = $userData['partner_pass'];
                    $sTransfStr     = $iTimeOld . '%' . $id . '%' . $sUserName . '%' . $sPartnerPass;
                    $sToken         = $this->CommonFunction()->enTokenPass($sTransfStr);
                    //-----------------send mail----------
                    $sUrl = ' <a href="' . $_SERVER['HTTP_HOST'] . '/recover-password?token=' . $sToken . '" style = "color:red;text-decoration: none;display:inline-block"><strong>tại đây</strong></a>';
                    $emailData = array(
                        'email'     => $userData['email'],
                        'title'     => 'Thiết lập lại mật khẩu đăng nhập ECard Portal',
                        'content'   => $this->content($userData, $sUrl),
                    );

                    try {
                        if ($this->sendMail($emailData) != null) {
                            throw new Exception("Gửi email thất bại.");
                        } else {
                            $aMessages['message'] = 'Đường dẫn lấy lại mật khẩu vừa được gửi tới <strong>'.$userData['email']. '</strong>, vui lòng kiểm tra email.';
                            $this->flashMessenger()->addSuccessMessage($aMessages['message']);
                            return $this->redirect()->toRoute('forget-password');
                        }
                    } catch (\Exception $e) {
                        $aMessages['message'] = $e->getMessage();
                    }
                }
            } else {
                $messageErr = $oForm->getMessages();
                if(isset($messageErr['captcha']) && (empty($aMessages['message']))) {
                    $aMessages['message'] = 'Mã captcha không đúng.';
                }
            }
        }
        $oViewModel = new ViewModel();
        $oViewModel->setVariables(array(
            'aMessages'         => $aMessages,
            'oForm'            => $oForm
        ));

        $oViewModel->setTerminal(true);
        return $oViewModel;
    }

    public function recoverPasswordAction()
    {
        $aMessages = array("message" => '', 'error' => true, 'hide' => false);
        $oForm = new RecoverPassForm();
        $sToken              = $this->params()->fromQuery('token', '');
        $sResult = $this->CommonFunction()->deTokenPass($sToken);
        $aDataInfo = explode('%', $sResult);
        
        if (empty($sToken) || count($aDataInfo) != 4) {
            return $this->redirect()->toRoute('login');
        } else {
            $aFilter = array(
                'id'        => $aDataInfo[1],
                'partner_username' => $aDataInfo[2]
            );

            if ((int)$aDataInfo[0] <= time()) {
                $aMessages['message'] = 'Đường dẫn đã hết hạn. ';
                $aMessages['hide'] = true;
            } else {
                if ($this->getRequest()->isPost()) {
                    $aPostData = $this->getRequest()->getPost()->toArray();
                    $oForm->setData($aPostData);
                    $aUserInfo = $this->partnerTable->FindExistUsername($aFilter);
                    if ($aUserInfo) {
                        if ($oForm->isValid()) {
                            $oBcrypt = new Bcrypt();
                            $aData = $oForm->getData();
                            if ($aUserInfo['partner_pass'] != $aDataInfo[3]) {
                                $aMessages['message'] = 'Mật khẩu đã được cập nhật, Đường dẫn này không còn hiệu lực.';
                                $aMessages['hide'] = true;
                            } else {
                                $id = (int)$aUserInfo['id'];
                                if ($id > 0) {
                                    $aDataUpdate = array(
                                        'partner_pass' => $oBcrypt->create($aData['new_password'])
                                    );
                                    $this->partnerTable->update($id, $aDataUpdate);
                                    $this->authManager->logout();
                                    $aMessages['message'] = 'Thay đổi mật khẩu thành công! <a href = "/login">Nhấp vào đây để đăng nhập.</a>';
                                    $aMessages['error'] = false;
                                    $aMessages['hide'] = true;
                                }
                            }
                        }
                    }
                }
            }
        }

        $oViewModel = new ViewModel();
        $oViewModel->setVariables(array(
            'oForm'             => $oForm,
            'aMessages'         => $aMessages,
        ));

        $oViewModel->setTerminal(true);
        return $oViewModel;
    }

    protected function sendMail($emailData)
    {
        $sendMailer = new SendMailer();
        $sendMailer->setMailTo($emailData['email']);
        $sendMailer->setTitle($emailData['title']);
        $sendMailer->setBody($emailData['content']);
        return $sendMailer->sendFromPortal();
    }

    protected function content($userData, $url)
    {
        $template = file_get_contents('./data/template/welcome-email.html', true);
        $template = str_replace('{{name}}', $userData['name'], $template);
        $template = str_replace('{{url}}', $url, $template);
        $template = str_replace('{{contact_name}}', $userData['agency_flw_name'], $template);
        $template = str_replace('{{contact_phone}}', $userData['agency_flw_phone'], $template);
        $template = str_replace('{{contact_email}}', $userData['agency_flw_email'], $template);
        $template = mb_convert_encoding($template, 'UTF-8', mb_detect_encoding($template, 'UTF-8', true));
        return $template;
    }
}
