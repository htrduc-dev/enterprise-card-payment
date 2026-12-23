<?php

namespace Account\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Laminas\Authentication\AuthenticationService;
use Laminas\Session\Container;

use Account\Model\CardPartnerTable;

class CurrentAccountPlugin extends AbstractPlugin
{
    private $partnerTable;
    private $authService;
    private $infoAccount = null;

    public function __construct(CardPartnerTable $partnerTable, AuthenticationService $authService)
    {
        $this->partnerTable      = $partnerTable;
        $this->authService      = $authService;
    }

    public function __invoke($useCachedUser = true)
    {
        if ($useCachedUser && $this->infoAccount !== null) {
            return $this->infoAccount;
        }

        // Check if user is logged in.
        if ($this->authService->hasIdentity()) {

            $this->infoAccount = $this->partnerTable->findByUsername($this->authService->getIdentity());
            if ($this->infoAccount == null) {
                throw new \Exception('Not found user with such username');
            }

            $oGlobalAccount = new Container('globalAccount');
            $oGlobalAccount->company_id     = $this->infoAccount->company_id;
            $oGlobalAccount->province_id    = $this->infoAccount->province_id;
            $oGlobalAccount->partner_type   = $this->infoAccount->partner_type;

            return $this->infoAccount;
        }

        return null;
    }
}
