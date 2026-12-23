<?php

namespace Application\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Laminas\Authentication\AuthenticationService;
use Application\View\Helper\CurrentAccount;

use Account\Model\CardPartnerTable;

class CurrentAccountFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $partnerTable = $container->get(CardPartnerTable::class);
        $authService = $container->get(AuthenticationService::class);

        return new CurrentAccount($partnerTable, $authService);
    }
}
