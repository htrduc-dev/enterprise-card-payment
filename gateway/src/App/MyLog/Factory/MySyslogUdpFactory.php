<?php
namespace App\MyLog\Factory;

use Psr\Container\ContainerInterface;
use App\MyLog\MySyslogUdp;

class MySyslogUdpFactory
{
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $aConfig = $container->get('config');
        
        return new MySyslogUdp($aConfig);
    }
}

