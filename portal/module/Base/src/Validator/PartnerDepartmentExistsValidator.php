<?php

namespace Base\Validator;

use Laminas\Validator\AbstractValidator;

class PartnerDepartmentExistsValidator extends AbstractValidator
{

    protected $options = array(
        'table'         => null,
        'infoData'      => null
    );

    // Validation failure message IDs.
    const NOT_SCALAR  = 'notScalar';
    const USER_EXISTS = 'userExists';

    /**
     * Validation failure messages.
     * @var array
     */
    protected $messageTemplates = array(
        self::NOT_SCALAR  => "The name must be a scalar value",
        self::USER_EXISTS  => "Tên đã tồn tại, vui lòng chọn tên khác"
    );

    /**
     * Constructor.
     */
    public function __construct($options = null)
    {
        if (is_array($options)) {
            if (isset($options['table'])) {
                $this->options['table'] = $options['table'];
            }
            if (isset($options['infoData'])) {
                $this->options['infoData'] = $options['infoData'];
            }
        }

        parent::__construct($options);
    }

    /**
     * Check if user exists.
     */
    public function isValid($value)
    {
        if (!is_scalar($value)) {
            $this->error(self::NOT_SCALAR);
            return false;
        }

        // echo "<pre>";
        // print_r($this->options['table']);
        // echo "</pre>";
        // exit();

        $aResult = $this->options['table']->checkExistName($value, $this->options['infoData']);

        if (!isset($aResult['id'])) {
            $isValid = true;
        } else {
            $isValid = false;
        }

        if (!$isValid) {
            $this->error(self::USER_EXISTS);
        }

        return $isValid;
    }
}
