<?php
namespace WebApp\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use WebApp\Model\CPRegInfTable;
use WebApp\Handler\CPRegisterHandler;

class CPRegisterHandlerFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        $cpRegInfTable = $container->get( CPRegInfTable::class );
        
        return new CPRegisterHandler($cpRegInfTable);
    }
}

