<?php
namespace CardPartner\Validator;

use Laminas\Validator\AbstractValidator;

class CardPartnerTaxCodeValidator extends AbstractValidator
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
        self::DATA_EXISTS  => "Dữ liệu đã tồn tại. Vui lòng nhập dữ liệu khác"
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
            'tax_code'      => $value,
            'company_id'    => isset($infoData['company_id']) ? (int)$infoData['company_id'] : 0,
            'id'            => isset($infoData['id']) ? (int)$infoData['id'] : 0,
        );
        
        $aResult = $this->options['table']->checkExistTaxCode($aFilter);
        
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

