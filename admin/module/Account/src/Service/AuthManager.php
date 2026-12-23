<?php
namespace Account\Service;

use Laminas\Authentication\AuthenticationService;
use Account\Model\AgencyTable;
use Laminas\Authentication\Result;
use Laminas\Session\SessionManager;
use Laminas\Session\Container;
use Account\Model\FunctionsTable;
use Account\Model\RoleFunctionTable;
use Application\Service\MongoDBClientService;

class AuthManager
{
    // Constants returned by the access filter.
    const ACCESS_GRANTED = 1; // Access to the page is granted.
    const AUTH_REQUIRED  = 2; // Authentication is required to see the page.
    const ACCESS_DENIED  = 3; // Access to the page is denied.
    
    private $aGlobalConfig;
    
    /**
     * Authentication service.
     * @var \Laminas\Authentication\AuthenticationService
     */
   
    private $authService;
    
    private $sessionManager;
    
    private $agencyTable;
    private $functionTable;
    private $roleFunctionTable;
    
    private $aWhiteList;
    
    /**
     * Constructs the service.
     */
    public function __construct($aGlobalConfig, AuthenticationService $authService, SessionManager $sessionManager, 
        AgencyTable $agencyTable, FunctionsTable $functionTable, RoleFunctionTable $roleFunctionTable)
    {
        $this->aGlobalConfig        = $aGlobalConfig;
        $this->authService          = $authService;
        $this->sessionManager       = $sessionManager;
        $this->agencyTable          = $agencyTable;
        $this->functionTable        = $functionTable;
        $this->roleFunctionTable    = $roleFunctionTable;
    }
    
    /**
     * Performs a login attempt. If $rememberMe argument is true, it forces the session
     * to last for one month (otherwise the session expires on one hour).
     */
    public function login($username, $password, $rememberMe)
    {
        // Check if user has already logged in. If so, do not allow to log in twice.
        if ( $this->authService->getIdentity() != null ) {
            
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
        if ( $result->getCode() == Result::SUCCESS && $rememberMe) {
            // Session cookie will expire in 1 month (30 days).
            $this->sessionManager->rememberMe(60*60*24*30);
        }
        
        return $result;
    }
    
    /**
     * Performs user logout.
     */
    public function logout()
    {
        // Allow to log out only when user is logged in.
        if ($this->authService->getIdentity() != null ) {
            $this->authService->clearIdentity();
        }
        session_destroy();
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
        if ( $this->authService->hasIdentity() ) {
            $infoAccount = $this->agencyTable->findByUsername($this->authService->getIdentity());
            
            if ( isset($infoAccount->id) ) {
                $oGlobalAccount = new Container('globalAccount');
                $oGlobalAccount->agency_id      = $infoAccount['id'];
                $oGlobalAccount->company_id     = $infoAccount['company_id'];
                //$oGlobalAccount->province_id    = $infoAccount['province_id'];
                $oGlobalAccount->role_id        = $infoAccount['role_id'];
                $oGlobalAccount->super_admin    = $infoAccount['super_admin'];
                
                $iGlobalProvince = isset($_GET['glb_province']) ? $_GET['glb_province'] : 0;
                if ( $iGlobalProvince > 0 ) {
                    $oGlobalAccount->province_id = $iGlobalProvince;
                }
                else {
                    if ( empty($oGlobalAccount->province_id) ) {
                        $oGlobalAccount->province_id = $infoAccount['province_id'];
                    }
                }
            }
            else {
                $this->logout();
                header('Location: /login');
                exit();
            }
        }
    }
    
    public function filterPermission($sControllerName, $sActionName)
    {
        
        $bAccessGranted = strpos($sControllerName, 'FilterDataController');
        if ( $bAccessGranted ) {
            return self::ACCESS_GRANTED;
        }
        
        if ( $sControllerName == 'Application\Controller\ManageFileController' ) {
            return self::ACCESS_GRANTED;
        }
        if ( $sActionName == 'searchSelect' ) {
            return self::ACCESS_GRANTED;
        }
        
        
        //-- Start While list
        $bolWhileList = false;
        $aWhiteList = $this->getWhileList();
        foreach ($aWhiteList as $itemWhileList) {
            if ($itemWhileList['controller'] == $sControllerName) {
                if ( $itemWhileList['action'] == $sActionName ) {
                    $bolWhileList = true;
                    break;
                }
            }
        }
        if ($bolWhileList) {
            return self::ACCESS_GRANTED;
        }
        //-- End While list
        
        
        //-- Get Info Function
        $aFilterFunction = array(
            'controller'    => $sControllerName,
            'action'        => $sActionName,
            'type'          => 1,
        );
        $infoFunction = $this->functionTable->getDataV2($aFilterFunction);
        
        
        //-- Get Info Account
        $sUsername = $this->authService->getIdentity();
        $infoAccount = $this->agencyTable->findByUsername($this->authService->getIdentity());
        
        
        $this->writeLog($infoAccount, $infoFunction);
        
        //-- Start Permission -------------------
        if ( $infoAccount->super_admin == 1 ) {
            return self::ACCESS_GRANTED;
        }
        else {
            if ( !isset($infoFunction['id']) ) {
                return self::AUTH_REQUIRED;
            }
        }
        
        
        $iCompanyId = $infoAccount->company_id;
        $iRoleId = $infoAccount->role_id;
        $aFilterRoleFunction = array(
            'company_id'        => 0,
            'role_id'           => $iRoleId,
            'function_id'       => $infoFunction['id'],
        );
        $infoRoleFunction = $this->roleFunctionTable->getDataV2($aFilterRoleFunction);
        if ( !isset($infoRoleFunction->id) ) {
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
            'type' => 1,
        );
        $infoCurrentMenu = $this->functionTable->getDataV2($aFilterMenu);
        
        return $infoCurrentMenu;
    }
    
    protected function writeLog($infoAccount, $infoFunction)
    {
        if ( isset($infoFunction->write_log) && $infoFunction->write_log == 1 ) {
            $aDataLog = array(
                'company_id'                => $infoAccount->company_id,
                'agency_id'                 => $infoAccount->id,
                'agency_username'           => $infoAccount->username,
                'agency_fullname'           => $infoAccount->fullname,
                'function_id'               => $infoFunction->id,
                'function_name'             => $infoFunction->name,
                'parent_id'                 => $infoFunction->parent_id,
                'type'                      => $infoFunction->type,
                'function_url'              => $infoFunction->url,
                'controller'                => $infoFunction->controller,
                'action'                    => $infoFunction->action,
            );
            
            $aDataLog['request'] = isset($_REQUEST) ? json_encode($_REQUEST) : '';
            $oMongoDBClientService = new MongoDBClientService($this->aGlobalConfig);
            $oMongoDBClientService->logAction($aDataLog);
        }
        
        /*
        if ( isset($_REQUEST) && count($_REQUEST) > 0 ) {
            
            $logger = new \Monolog\Logger('ecard');
            $handler = new \Monolog\Handler\SyslogUdpHandler(getenv('SYSLOG_HOST') ?: '127.0.0.1', 514, 0, 200, true, 'ecard');
            
            $dateFormat = "Y n j, g:i a";
            $output = "%datetime% > %level_name% > %message% %context% %extra%\n";
            $formatter = new \Monolog\Formatter\LineFormatter($output, $dateFormat);
            
            //$formatter = new \Monolog\Formatter\ChromePHPFormatter();
            
            $handler->setFormatter($formatter);
            $logger->pushHandler($handler);
            $logger->info('Log từ hệ thống ECard Staging : '. json_encode($_REQUEST));
        }
        */
    }
    
    protected function getWhileList()
    {
        $this->aWhiteList = [
            [
                'controller' => 'Application\Controller\IndexController',
                'action' => 'index',
            ],
            [
                'controller' => 'Card\Controller\CardController',
                'action' => 'searchPartner',
            ],
            [
                'controller' => 'Card\Controller\CardController',
                'action' => 'searchPartnerCard',
            ],
            [
                'controller' => 'Card\Controller\PayOfflineController',
                'action' => 'lookupCard',
            ],
            [
                'controller' => 'Card\Controller\PayOfflineController',
                'action' => 'lookupTaxi',
            ],
            [
                'controller' => 'Card\Controller\PayOfflineController',
                'action' => 'lookupDriver',
            ],
            [
                'controller' => 'Card\Controller\BatchController',
                'action' => 'optionSelect',
            ],
            [
                'controller' => 'CardPartner\Controller\CardPartnerController',
                'action' => 'frmSearchPartner',
            ],
            [
                'controller' => 'CardPartner\Controller\CardPartnerController',
                'action' => 'searchPartner',
            ],
            [
                'controller' => 'CardPartner\Controller\CardPartnerController',
                'action' => 'infoPartner',
            ],
            [
                'controller' => 'CardPartner\Controller\CardPartnerController',
                'action' => 'checkPartnerCode',
            ],
            [
                'controller'    => 'CardPartner\Controller\CardPartnerController',
                'action'        => 'searchPublish',
            ],
            [
                'controller'    => 'Application\Controller\IndexController',
                'action'        => 'notify',
            ],
            
        ];
        
        
        return $this->aWhiteList;
    }
}

