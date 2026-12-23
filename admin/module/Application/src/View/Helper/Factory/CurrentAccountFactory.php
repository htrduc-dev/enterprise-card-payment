<?php
namespace Application\View\Helper\Factory;

use Interop\Container\ContainerInterface;
use Account\Model\AgencyTable;
use Laminas\Authentication\AuthenticationService;
use Application\View\Helper\CurrentAccount;

class CurrentAccountFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $agencyTable = $container->get(AgencyTable::class);
        $authService = $container->get(AuthenticationService::class);
        
        return new CurrentAccount($agencyTable, $authService);
    }
}

