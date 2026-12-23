<?php
namespace Card\Validator;

use Laminas\Validator\AbstractValidator;

class CardMobileValidator extends AbstractValidator
{
    protected $options = [
        'table'         => null,
        'aFilter'       => null
    ];
    
    const NOT_SCALAR  = 'notScalar';
    const DATA_EXISTS = 'dataExists';
    
    protected $messageTemplates = array(
        self::NOT_SCALAR    => "Vui lòng nhập thông tin",
        self::DATA_EXISTS   => "Số điện thoại đã được khai báo ở thẻ khác."
    );
    
    public function __construct($options = null)
    {
        if ( is_array($options) ) {
            if ( isset($options['table']) ) {
                $this->options['table'] = $options['table'];
            }
            if( isset($options['aFilter']) ) {
                $this->options['aFilter'] = $options['aFilter'];
            }
        }
        
        parent::__construct($options);
    }
    
    public function isValid($value)
    {
        if ( !is_scalar($value) ) {
            $this->error(self::NOT_SCALAR);
            return false;
        }
        
        $aFilter = $this->options['aFilter'];
        $aFilter['mobile'] = $value;
        
        $aResult = $this->options['table']->checkExistMobile($aFilter);
        
        if ( !isset($aResult['id']) ) {
            $isValid = true;
        }
        else {
            $isValid = false;
        }
        
        // If there were an error, set error message.
        if( !$isValid ) {
            $this->error(self::DATA_EXISTS);
        }
        
        return $isValid;
    }
}

