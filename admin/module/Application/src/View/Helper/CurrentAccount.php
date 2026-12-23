<?php
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Account\Model\AgencyTable;
use Laminas\Authentication\AuthenticationService;
use Laminas\Session\Container;

class CurrentAccount extends AbstractHelper
{
    private $agencyTable;
    private $authService;
    private $infoAccount = null;
    
    public function __construct(AgencyTable $agencyTable, AuthenticationService $authService)
    {
        $this->agencyTable = $agencyTable;
        $this->authService = $authService;
    }
    
    public function __invoke($useCachedUser = true)
    {
        if ( $useCachedUser && $this->infoAccount !== null ) {
            return $this->infoAccount;
        }
        
        // Check if user is logged in.
        if ( $this->authService->hasIdentity() ) {
            
            $this->infoAccount = $this->agencyTable->findByUsername($this->authService->getIdentity());
            if ( $this->infoAccount == null ) {
                throw new \Exception('Not found user with such username');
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

