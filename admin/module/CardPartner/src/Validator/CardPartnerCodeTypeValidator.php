<?php
namespace CardPartner\Validator;

use Laminas\Validator\AbstractValidator;

class CardPartnerCodeTypeValidator extends AbstractValidator
{
    protected $options = array(
        'table'         => null,
        'infoData'      => null,
    );
    
    // Validation failure message IDs.
    const NOT_SCALAR            = 'notScalar';
    const DATA_EXISTS           = 'dataExists';
    const DATA_LENGTH_10        = 'dataLength10';
    const DATA_LENGTH_1014      = 'dataLength1041';
    const DATA_LENGTH_16      = 'dataLength1041';
    
    /**
     * Validation failure messages.
     * @var array
     */
    protected $messageTemplates = array(
        self::NOT_SCALAR            => "Vui lòng nhập thông tin",
        self::DATA_EXISTS           => "Dữ liệu đã tồn tại. Vui lòng nhập dữ liệu khác",
        self::DATA_LENGTH_10        => "MST của công ty phải đúng 10 chữ số",
        self::DATA_LENGTH_1014      => "MST của chi nhánh/VPDD phải từ 10 đến 14 chữ số",
        self::DATA_LENGTH_16        => "MST của doanh nghiệp nước ngoài phải đúng 16 chữ số",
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
        
        $iLenValue = strlen($value);
        if ( $infoData['partner_type'] == 0 ) {
            if ( $iLenValue != 10 ) {
                $this->error(self::DATA_LENGTH_10);
                return false;
            }
        }
        elseif ( $infoData['partner_type'] == 2 || $infoData['partner_type'] == 3 ) {
            if ( $iLenValue < 10 || $iLenValue > 14 ) {
                $this->error(self::DATA_LENGTH_1014);
                return false;
            }
        }
        elseif ( $infoData['partner_type'] == 4 ) { 
            return true;
        }
        elseif ( $infoData['partner_type'] == 5 ) {
            if ( $iLenValue != 16 ) {
                $this->error(self::DATA_LENGTH_1014);
                return false;
            }
        }
       
        
        $aFilter = array(
            'partner_code_type' => $value,
            'company_id'        => isset($infoData['company_id']) ? (int)$infoData['company_id'] : 0,
            'partner_type'      => (int)$infoData['partner_type'],
            'id'                => isset($infoData['id']) ? (int)$infoData['id'] : 0,
        );
        
        $aResult = $this->options['table']->checkExistCodeType($aFilter);
        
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

