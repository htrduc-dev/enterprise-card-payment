<?php
namespace Account\Validator;

use Laminas\Validator\AbstractValidator;

class AgencyExistsValidator extends AbstractValidator
{
    protected $options = array(
        'table'         => null,
        'infoData'      => null
    );
    
    // Validation failure message IDs.
    const NOT_SCALAR  = 'notScalar';
    const DATA_EXISTS = 'dataExists';
    
    /**
     * Validation failure messages.
     * @var array
     */
    protected $messageTemplates = array(
        self::NOT_SCALAR  => "Vui lòng nhập thông tin",
        self::DATA_EXISTS  => "Tên đăng nhập đã tồn tại. Vui lòng chọn tên đăng nhập khác"
    );
    
    public function __construct($options = null)
    {
        if ( is_array($options) ) {
            if ( isset($options['table']) ) {
                $this->options['table'] = $options['table'];
            }
            if( isset($options['infoData']) ) {
                $this->options['infoData'] = $options['infoData'];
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
        
        $infoData = $this->options['infoData'];
        $aFilter = array(
            'username'      => $value,
            'id'            => isset($infoData['id']) ? (int)$infoData['id'] : 0,
        );
        
        $aResult = $this->options['table']->checkExistUsername($aFilter);
        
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

