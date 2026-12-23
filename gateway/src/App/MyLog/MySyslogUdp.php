<?php
namespace App\MyLog;

use Monolog\Logger;
use Monolog\Processor\GitProcessor;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\SyslogUdpHandler;

use date;

class MySyslogUdp
{
    private $aConfig;
    
    public function __construct($aConfig)
    {
        $this->aConfig = $aConfig;
    }
    
    public function infoRequest($oServerRequest, $sHandlerName = '')
    {
        $aLogData = $oServerRequest->getParsedBody();
        
        $sMessage = '';
        if ( !empty($sHandlerName) ) {
            $sMessage = $sHandlerName .' - '. $oServerRequest->getUri()->getPath();
        }
        else {
            $sMessage = $oServerRequest->getUri()->getPath();
        }
        
        //$this->writeFile('Come here MySyslogUdp - info 1.1');
        
        if ( isset($this->aConfig['syslog']) ) {
            //$this->writeFile('Come here MySyslogUdp - info 1.2');
            
            $aConfigSysLog = $this->aConfig['syslog'];
            
            $sNameLogger = $aConfigSysLog['channel'];
            $oLogger = new Logger($sNameLogger);
            $oLogger->pushProcessor(new GitProcessor());
            
            if ( $aConfigSysLog['debug'] ) {
                $sOutput = "%channel%.%level_name%: (%message%): %context%";
                $formatter = new LineFormatter($sOutput);
                
                $syslogHandler = new SyslogUdpHandler($aConfigSysLog['host'], $aConfigSysLog['port'], 0, Logger::INFO, true, $sNameLogger);
                $syslogHandler->setFormatter($formatter);
                $oLogger->pushHandler($syslogHandler);
                
                $oLogger->info($sMessage, $aLogData);
            }
            
        }
        
        //$this->writeFile('Come here MySyslogUdp - info 1.3');
    }
    
    public function writeData($aData, $sHandlerName = '')
    {
        $sMessage = $sHandlerName;
       
        if ( isset($this->aConfig['syslog']) ) {
            $aConfigSysLog = $this->aConfig['syslog'];
            
            $sNameLogger = $aConfigSysLog['channel'];
            $oLogger = new Logger($sNameLogger);
            $oLogger->pushProcessor(new GitProcessor());
            
            if ( $aConfigSysLog['debug'] ) {
                $sOutput = "%channel%.%level_name%: (%message%): %context%";
                $formatter = new LineFormatter($sOutput);
                
                $syslogHandler = new SyslogUdpHandler($aConfigSysLog['host'], $aConfigSysLog['port'], 0, Logger::INFO, true, $sNameLogger);
                $syslogHandler->setFormatter($formatter);
                $oLogger->pushHandler($syslogHandler);
                
                $aData = (array)$aData;
                $oLogger->info($sMessage, $aData);
            }
            
        }
    }
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." MySyslogUdp : ". $str ."\n";
        }
        
        if ( !is_dir($sPath) ) {
            mkdir($sPath, 0777, true);
        }
        
        $sFile = $sPath .'/'. date('Ymd') .'.txt';
        
        $myfile = fopen($sFile, "a+") or die("Unable to open file!");
        
        fwrite($myfile, $str);
        fclose($myfile);
    }
}

