<?php
namespace Account\Service;

use Laminas\Authentication\Adapter\AdapterInterface;
use Laminas\Authentication\Result;
use Laminas\Crypt\Password\Bcrypt;

use Account\Model\CardPartnerTable;

class AuthAdapter implements AdapterInterface
{
    private $username;
    private $password;
    private $agencyTable;
    
    public function __construct(CardPartnerTable $partnerTable)
    {
        $this->partnerTable = $partnerTable;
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
        $infoAccount = $this->partnerTable->findByUsername($this->username);
        
        if ( $infoAccount == null ) {
            return new Result(Result::FAILURE_IDENTITY_NOT_FOUND, null, ['Tài khoản không tồn tại.']);
        }
        
        $oBcrypt = new Bcrypt();
        $passwordHash = $infoAccount['partner_pass'];
        
        if ( $oBcrypt->verify($this->password, $passwordHash) ) {
            if ( $infoAccount['partner_type'] != 1 ) {
                if ( $infoAccount['status'] != 1 ) {
                    return new Result(Result::FAILURE, null, ['Tài khoản chưa được kích hoạt.']);
                }
            }

            return new Result(Result::SUCCESS, $this->username, ['Authenticated successfully.']);
        }       
        
        // If password check didn't pass return 'Invalid Credential' failure status.
        return new Result(Result::FAILURE_CREDENTIAL_INVALID, null, ['Mật khẩu không đúng.']);
    }
}

