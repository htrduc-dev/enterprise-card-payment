<?php
namespace Account\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Account\Model\AgencyTable;
use Laminas\Authentication\AuthenticationService;
use Laminas\Session\Container;
use Account\Model\RoleTable;
use Account\Service\AuthManager;

class CurrentAccountPlugin extends AbstractPlugin
{
    private $agencyTable;
    private $roleTable;
    private $authService;
    private $authManager;
    private $infoAccount = null;
    
    public function __construct(AgencyTable $agencyTable, RoleTable $roleTable, AuthenticationService $authService, AuthManager $authManager)
    {
        $this->agencyTable      = $agencyTable;
        $this->roleTable        = $roleTable;
        $this->authService      = $authService;
        $this->authManager      = $authManager;
    }
    
    public function __invoke($useCachedUser = true)
    {
        if ( $useCachedUser && $this->infoAccount !== null) {
            return $this->infoAccount;
        }
        
        // Check if user is logged in.
        if ( $this->authService->hasIdentity() ) {
            
            $this->infoAccount = $this->agencyTable->findByUsername($this->authService->getIdentity());
            if ( $this->infoAccount == null ) {
                throw new \Exception('Not found user with such username');
            }
            
            if ( $this->infoAccount['status'] != 1 ) {
                $this->authManager->logout();
                
                header('Location: /login');
                exit;
            }
            
            $this->infoAccount->privacy         = 0;
            $this->infoAccount->headquarter     = 0;
            if ( $this->infoAccount->role_id > 0 ) {
                $infoRole = $this->roleTable->getData($this->infoAccount->role_id);
                if ( isset($infoRole['id']) ) {
                    $this->infoAccount->privacy         = $infoRole['privacy'];
                    if ( $infoRole['level'] == 2 ) {
                        $this->infoAccount->headquarter = 1;
                    }
                }
            }
            
            $oGlobalAccount = new Container('globalAccount');
            if ( isset($oGlobalAccount->province_id) && $oGlobalAccount->province_id > 0 ) {
                $this->infoAccount->province_id = $oGlobalAccount->province_id;
            }
            
            return $this->infoAccount;
        }
        
        return null;
    }
}

