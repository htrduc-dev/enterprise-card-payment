<?php
namespace WebApp;

class ConfigProvider
{
    public function __invoke() : array
    {
        return [
            'dependencies' => $this->getDependencies(),
        ];
    }
    
    public function getDependencies() : array
    {
        return [
            'invokables' => [
                
            ],
            
            'factories'  => [
                Handler\CPRegisterHandler::class => Handler\Factory\CPRegisterHandlerFactory::class,
                
                Model\CPRegInfTable::class => Model\Factory\CPRegInfTableFactory::class,
                
            ],
        ];
    }
}

