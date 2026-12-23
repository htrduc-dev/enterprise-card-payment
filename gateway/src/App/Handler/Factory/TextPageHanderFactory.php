<?php
namespace App\Handler\Factory;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use App\Handler\TextPageHander;

class TextPageHanderFactory
{
    public function __invoke(ContainerInterface $container): RequestHandlerInterface
    {
        return new TextPageHander();
    }
}

