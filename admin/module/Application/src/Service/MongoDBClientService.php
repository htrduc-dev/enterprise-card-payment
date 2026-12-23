<?php
namespace Application\Service;

use MongoDB\Client;

class MongoDBClientService
{
    
    private $_db;
    
    public function __construct($aGlobalConfig)
    {
        $aConfig = $aGlobalConfig['mongodb'];
        if ($aConfig['host'] == '0.0.0.0') {
            $this->_db = false;
        }
        else {
            $uriMongoDbClient  = 'mongodb://'. $aConfig['host'] .':'. $aConfig['port'] .'/';

            try {
                $oMongoDbClient = new Client($uriMongoDbClient);
                $this->_db = $oMongoDbClient->mllDb;
            } catch (\Exception $e) {
                $this->_db = false;
            }
        }

    }
    
    public function logLogin($aData)
    {
        if ( $this->_db ) {
            
            $collection = $this->_db->agencyLogin;
            
            $aData['ip']            = $this->getClientIp();
            $aData['time']          = time();
            $aData['created_at']    = date("Y-m-d H:i:s");
            $aData['browser']       = $_SERVER['HTTP_USER_AGENT'];
            $aData['domain']        = $_SERVER['HTTP_HOST'];
            $collection->insertOne($aData);
        }
    }
    
    public function logAction($aData)
    {
        if ( $this->_db ) {
            
            $collection = $this->_db->agencyAction;
            
            $aData['ip']            = $this->getClientIp();
            $aData['time']          = time();
            $aData['created_at']    = date("Y-m-d H:i:s");
            $aData['browser']       = $_SERVER['HTTP_USER_AGENT'];
            $aData['url']           = $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
            $aData['session_id']    = session_id();
            $collection->insertOne($aData);
        }
    }
    
    protected function getClientIp() 
    {
        $sResult = '';
        if ( !empty($_SERVER['HTTP_X_REAL_IP']) ) {
            $sResult = $_SERVER['HTTP_X_REAL_IP'];
        } elseif ( !empty($_SERVER['REMOTE_ADDR']) ) {
            $sResult = $_SERVER['REMOTE_ADDR'];
        }
        return $sResult;
    }
}

