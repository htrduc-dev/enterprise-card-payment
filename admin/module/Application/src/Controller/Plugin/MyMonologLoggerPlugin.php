<?php
namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Monolog\Logger;
use Monolog\Handler\SyslogUdpHandler;

class MyMonologLoggerPlugin extends AbstractPlugin
{
    private $aGlobalConfig;
    
    protected $name = 'ecard';
    
    public function __construct($aGlobalConfig)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
    }
    
    public function writeInfo($aLog)
    {
        $aConfig = $this->aGlobalConfig['logger'];
        
        $oLogger = new Logger($this->name);
        $oHandler = new SyslogUdpHandler($aConfig['host'], $aConfig['port'], LOG_INFO, Logger::INFO, true, $aConfig['ident']);
    }
}

