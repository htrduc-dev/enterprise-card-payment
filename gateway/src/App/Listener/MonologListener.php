<?php
namespace App\Listener;

use Monolog\Logger;
use Monolog\Processor\GitProcessor;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\SyslogUdpHandler;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use Throwable;

class MonologListener
{
    /** @var array */
    private $aConfig;
    
    /** @var bool */
    private $debug;
    
    /** @var \Monolog\Logger */
    private $monolog;
    
    public function __construct($aConfig)
    {
        $this->aConfig = $aConfig;

        if ( isset($this->aConfig['syslog']) ) {
            
            //$this->writeFile('Come here MonologListener - __construct');
            
            $this->debug = $this->aConfig['syslog']['debug'];
            $sNameLogger = $this->aConfig['syslog']['channel'];
            
            $this->monolog = new Logger($sNameLogger);
            $this->monolog->pushProcessor(new GitProcessor());
            
        }
        else {
            $this->debug = false;
        }
        
    }
    
    public function __invoke(Throwable $error, ServerRequestInterface $oRequest, ResponseInterface $oResponse): void
    {
        if ( isset($this->aConfig['syslog']) ) {
            $aConfigSysLog = $this->aConfig['syslog'];
            
            //$this->writeFile('Come here MonologListener - __invoke');
            
            $context = [
                'file'      => $error->getFile(),
                'line'      => $error->getLine(),
                'code'      => $error->getCode(),
                'request'   => $oRequest->getParsedBody(),
                'exception' => $error,
            ];
            
            $sNameLogger = $aConfigSysLog['channel'];
            
            $sOutput = "%channel%.%level_name%: (%message%): %context%";
            $formatter = new LineFormatter($sOutput);
            
            if ($error instanceof \Error) {
                
                $syslogHandler = new SyslogUdpHandler($aConfigSysLog['host'], $aConfigSysLog['port'], 0, Logger::CRITICAL, true, $sNameLogger);
                $syslogHandler->setFormatter($formatter);
                $this->monolog->pushHandler($syslogHandler);
                
                $this->monolog->critical($error->getMessage(), $context);
                
            } 
            elseif ($error instanceof \ErrorException) {
                
                $syslogHandler = new SyslogUdpHandler($aConfigSysLog['host'], $aConfigSysLog['port'], 0, Logger::ERROR, true, $sNameLogger);
                $syslogHandler->setFormatter($formatter);
                $this->monolog->pushHandler($syslogHandler);
                
                $this->monolog->error($error->getMessage(), $context);
                
            } 
            else {
                
                $syslogHandler = new SyslogUdpHandler($aConfigSysLog['host'], $aConfigSysLog['port'], 0, Logger::WARNING, true, $sNameLogger);
                $syslogHandler->setFormatter($formatter);
                $this->monolog->pushHandler($syslogHandler);
                
                $this->monolog->warning($error->getMessage(), $context);
            }
            
        }
    }
    
    public function isEnabled(): bool
    {
        //return $this->debug === false;
        return $this->debug;
    }
    
    /**
     * Adds a log record at an arbitrary level.
     *
     * This method allows for compatibility with common interfaces.
     *
     * @param string|int $level   The log level
     * @param string     $message The log message
     * @param array      $context The log context
     */
    public function log($level, string $message, array $context = []): void
    {
        $this->monolog->log($level, $message, $context);
    }
    
    /**
     * Adds a log record at the DEBUG level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function debug(string $message, array $context = []): void
    {
        $this->monolog->debug($message, $context);
    }
    
    /**
     * Adds a log record at the INFO level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function info(string $message, array $context = []): void
    {
        $this->monolog->info($message, $context);
    }
    
    /**
     * Adds a log record at the NOTICE level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function notice(string $message, array $context = []): void
    {
        $this->monolog->notice($message, $context);
    }
    
    /**
     * Adds a log record at the WARNING level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->monolog->warning($message, $context);
    }
    
    /**
     * Adds a log record at the ERROR level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function error(string $message, array $context = []): void
    {
        $this->monolog->error($message, $context);
    }
    
    /**
     * Adds a log record at the CRITICAL level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function critical(string $message, array $context = []): void
    {
        $this->monolog->critical($message, $context);
    }
    
    /**
     * Adds a log record at the ALERT level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function alert(string $message, array $context = []): void
    {
        $this->monolog->alert($message, $context);
    }
    
    /**
     * Adds a log record at the EMERGENCY level.
     *
     * @param string $message The log message
     * @param array  $context The log context
     */
    public function emergency(string $message, array $context = []): void
    {
        $this->monolog->emergency($message, $context);
    }
    
    
    
    protected function writeFile($str)
    {
        
        $sPath = $_SERVER['DOCUMENT_ROOT'];
        //$sPath = str_replace('index.php', 'logs', $sPath);
        $sPath = $sPath .'/'. date("Y") .'/'. date("m");
        
        if ( !empty($str) ) {
            $str = date('Ymd H:i:s') ." Monolog : ". $str ."\n";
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

