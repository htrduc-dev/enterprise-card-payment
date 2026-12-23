<?php

namespace Account\Service;

use Laminas\Authentication\AuthenticationService;
use Laminas\Authentication\Result;
use Laminas\Session\SessionManager;
use Laminas\Session\Container;

use Account\Model\CardPartnerTable;
use Account\Model\FunctionsTable;

class AuthManager
{
    // Constants returned by the access filter.
    const ACCESS_GRANTED = 1; // Access to the page is granted.
    const AUTH_REQUIRED  = 2; // Authentication is required to see the page.
    const ACCESS_DENIED  = 3; // Access to the page is denied.

    /**
     * Authentication service.
     * @var \Laminas\Authentication\AuthenticationService
     */
    private $authService;

    private $sessionManager;

    private $partnerTable;
    private $functionTable;

    private $aWhiteList;

    /**
     * Constructs the service.
     */
    public function __construct(
        AuthenticationService $authService,
        SessionManager $sessionManager,
        CardPartnerTable $partnerTable,
        FunctionsTable $functionTable
    ) {
        $this->authService          = $authService;
        $this->sessionManager       = $sessionManager;
        $this->partnerTable          = $partnerTable;
        $this->functionTable        = $functionTable;
    }

    /**
     * Performs a login attempt. If $rememberMe argument is true, it forces the session
     * to last for one month (otherwise the session expires on one hour).
     */
    public function login($username, $password, $rememberMe)
    {
        // Check if user has already logged in. If so, do not allow to log in twice.
        if ($this->authService->getIdentity() != null) {
            header('Location: /');
            exit();
        }

        // Authenticate with login/password.
        $authAdapter = $this->authService->getAdapter();
        $authAdapter->setUsername($username);
        $authAdapter->setPassword($password);
        $result = $this->authService->authenticate();

        // If user wants to "remember him", we will make session to expire in
        // one month. By default session expires in 1 hour (as specified in our
        // config/global.php file).
        if ($result->getCode() == Result::SUCCESS && $rememberMe) {
            // Session cookie will expire in 1 month (30 days).
            $this->sessionManager->rememberMe(60 * 60 * 24 * 30);
        }

        return $result;
    }

    /**
     * Performs user logout.
     */
    public function logout()
    {
        // Allow to log out only when user is logged in.
        if ($this->authService->getIdentity() != null) {
            $this->authService->clearIdentity();
        }
    }

    public function checkLogin()
    {
        if ( !$this->authService->hasIdentity() ) {
            return self::ACCESS_DENIED;
        } 
        else {
            return self::ACCESS_GRANTED;
        }
    }

    public function writeSessionContainer()
    {
        if ($this->authService->hasIdentity()) {
            $infoAccount = $this->partnerTable->findByUsername($this->authService->getIdentity());

            if (isset($infoAccount->id)) {

                $oGlobalAccount = new Container('globalAccount');
                $oGlobalAccount->agency_id      = $infoAccount['id'];
                $oGlobalAccount->company_id     = $infoAccount['company_id'];
                $oGlobalAccount->province_id    = $infoAccount['province_id'];
            } else {
                $this->logout();
                header('Location: /login');
                exit();
            }
        }
    }

    public function filterPermission($sControllerName, $sActionName)
    {

        $bolWhileList = false;
        $aWhiteList = $this->getWhileList();
        foreach ($aWhiteList as $itemWhileList) {
            if ($itemWhileList['controller'] == $sControllerName) {
                if ($itemWhileList['action'] == $sActionName) {
                    $bolWhileList = true;
                    break;
                }
            }
        }

        if ( $sControllerName  == 'Card\Controller\CardController' ) {
            $bolWhileList = true;
        }


        if ( $bolWhileList ) {
            return self::ACCESS_GRANTED;
        }

        // $sUsername = $this->authService->getIdentity();
        // $infoAccount = $this->partnerTable->findByUsername($this->authService->getIdentity());

        //-- Start Permission -------------------
        // $iCompanyId = $infoAccount->company_id;

        $aFilterFunction = array(
            'controller'    => $sControllerName,
            'action'        => $sActionName,
            'type'          => 3,
        );
        $infoFunction = $this->functionTable->getDataV2($aFilterFunction);

        if ( !isset($infoFunction['id']) ) {
            return self::AUTH_REQUIRED;
        }

        /*
         echo "<pre>";
         print_r($infoFunction);
         echo "</pre>";
         
         echo "<pre>";
         print_r($aFilterRoleFunction);
         echo "</pre>";
         
         echo "<pre>";
         print_r($infoRoleFunction);
         echo "</pre>";
        */
        //-- End Permission -------------------

        return self::ACCESS_GRANTED;
    }

    public function getCurrentFunction($sControllerName, $sActionName)
    {
        $aFilterMenu = array(
            'controller' => $sControllerName,
            'action' => $sActionName,
            'type' => 3,
        );

        $infoCurrentMenu = $this->functionTable->getDataV2($aFilterMenu);

        return $infoCurrentMenu;
    }

    protected function getWhileList()
    {
        $this->aWhiteList = [
            [
                'controller'    => 'Application\Controller\IndexController',
                'action'        => 'index',
            ],
            [
                'controller'    => 'Account\Controller\CardPartnerController',
                'action'        => 'showDiscount',
            ],
            
        ];


        return $this->aWhiteList;
    }

    public function clearStaffListSession($sControllerName, $sessionContainerInitPage)
    {
        if ($sControllerName != 'Base\Controller\ImportPartnerStaffController') {
            if(isset($sessionContainerInitPage->staff_list)) {
                unset($sessionContainerInitPage->staff_list);
            }
        }
    }
}
