<?php
namespace Account\Service;

use Laminas\Authentication\Adapter\AdapterInterface;
use Account\Model\AgencyTable;
use Laminas\Authentication\Result;
use Laminas\Crypt\Password\Bcrypt;
use Application\Service\MongoDBClientService;

class AuthAdapter implements AdapterInterface
{
    private $aGlobalConfig;
    private $username;
    private $password;
    private $agencyTable;
    
    public function __construct($aGlobalConfig, AgencyTable $agencyTable)
    {
        $this->aGlobalConfig    = $aGlobalConfig;
        $this->agencyTable      = $agencyTable;
    }
    
    public function setUsername($username)
    {
        $this->username = $username;
    }
    
    public function setPassword($password)
    {
        $this->password = (string)$password;
    }
    
    public function authenticate()
    {
        $infoAccount = $this->agencyTable->findByUsername($this->username);
        
        if ( isset($infoAccount['id']) ) {
            $aDataLog = array(
                'company_id'        => $infoAccount['company_id'],
                'province_id'       => $infoAccount['province_id'],
                'fullname'          => $infoAccount['fullname'],
                'username'          => $this->username,
                'login_success'     => 1
            );
        }
        else {
            $aDataLog = array(
                'username'          => $this->username,
                'login_success'     => 0
            );
        }
        
        // Write log MongoDb
        $oMongoDBClientService = new MongoDBClientService($this->aGlobalConfig);
        $oMongoDBClientService->logLogin($aDataLog);
        
        if ( $infoAccount == null ) {
            return new Result(Result::FAILURE_IDENTITY_NOT_FOUND, null, ['Tài khoản không tồn tại.']);
        }
        
        $oBcrypt = new Bcrypt();
        $passwordHash = $infoAccount['password'];
        
        if ( $oBcrypt->verify($this->password, $passwordHash) ) {
            
            if ( $infoAccount['status'] != 1 ) {
                return new Result(Result::FAILURE, null, ['Tài khoản chưa được kích hoạt.']);
            }
            
            return new Result(Result::SUCCESS, $this->username, ['Authenticated successfully.']);
        }       
        
        // If password check didn't pass return 'Invalid Credential' failure status.
        return new Result(Result::FAILURE_CREDENTIAL_INVALID, null, ['Invalid credentials.']);
    }
}

