<?php

namespace Card\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Card\Validator\CardExistsValidator;

class CardByStaffAddForm extends Form
{
    private $cardInfoTable = null;
    private $aFilter = null;

    public function __construct($cardInfoTable = null, $aFilter = null)
    {
        parent::__construct();

        $this->cardInfoTable = $cardInfoTable;
        $this->aFilter = $aFilter;

        $this->addElements();
        $this->addInputFilter();
    }

    protected function addElements()
    {

        $this->add([
            'type'  => 'text',
            'name' => 'card_name',
            'attributes' => [
                'class' => 'form-control',
                'style' => 'text-transform: uppercase',

            ],
        ]);

        $this->add([
            'type'  => 'text',
            'name' => 'mobile',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => TRUE,

            ],
        ]);

        $this->add([
            'type'  => 'Text',
            'name' => 'issued_date',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'from-date',
            ],
        ]);

        $this->add([
            'type'  => 'Text',
            'name' => 'expiry_date',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'to-date',
            ],
        ]);

        $this->add([
            'type'  => 'Text',
            'name' => 'card_limit',
            'attributes' => [
                'class' => 'form-control inputmask',
            ],
        ]);

        $this->add([
            'type'  => 'Text',
            'name' => 'card_limit_day',
            'attributes' => [
                'class' => 'form-control inputmask',
            ],
        ]);

   
        $this->add([
            'type'  => 'Select',
            'name' => 'card_class',
            'attributes' => [
                'class' => 'form-control',
                'value' => '1'
            ],
        ]);

        $this->add([
            'type'  => 'csrf',
            'name' => 'csrf',
            'options' => [
                'csrf_options' => [
                    'timeout' => 1200
                ]
            ],
        ]);
    }

    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);


        $inputFilter->add([
            'name'     => 'card_pin',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => [
                [
                    'name'    => 'Digits',
                    'options' => [
                        'messages' => [
                            'notDigits'  => 'Mã PIN chỉ chứa các ký tự số',
                        ]
                    ]
                ],
                [
                    'name'    => 'StringLength',
                    'options' => [
                        'min' => 6,
                        'max' => 6,
                        'messages' => [
                            'stringLengthTooShort'  => 'Mã PIN bao gồm 6 ký tự số',
                            'stringLengthTooLong'   => 'Mã PIN bao gồm 6 ký tự số'
                        ]
                    ],
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'card_name',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
                ['name' => 'StringToUpper'],

            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => [
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        ]
                    ]
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'mobile',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => [
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        ]
                    ]
                ],
                [
                    'name' => CardExistsValidator::class,
                    'options' => [
                        'table' => $this->cardInfoTable,
                        'aFilter' => $this->aFilter
                    ],
                ],
                [
                    'name' => 'Regex',
                    'options' => [
                        'pattern' => '/(0)+([0-9]{9,10})\b/',
                        'messages' => [
                            'regexNotMatch' => 'Số điện thoại không đúng định dạng'
                        ]
                    ]
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'issued_date',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                [
                    'name' => 'DatetimeFormatter',
                    'options' => [
                        'format' => 'Y-m-d',
                    ]
                ],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
            ],
        ]);


        $inputFilter->add([
            'name'     => 'expiry_date',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                [
                    'name' => 'DatetimeFormatter',
                    'options' => [
                        'format' => 'Y-m-d',
                    ]
                ],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'card_limit',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                [
                    'name' => 'NumberFormat',
                    'options' => array(
                        'locale' => 'en_US',
                    ),
                ],
            ],
            'validators' => [
                [
                    'name'    => 'Digits',
                    'options' => [
                        'messages' => [
                            'notDigits'  => 'Chỉ chứa các ký tự số',
                        ]
                    ]
                ],
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => -1,
                        'messages' => [
                            'notGreaterThan'  => 'Vui lòng nhập số không âm',
                        ]
                    ],
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'card_limit_day',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                [
                    'name' => 'NumberFormat',
                    'options' => array(
                        'locale' => 'en_US',
                    ),
                ],
            ],
            'validators' => [
                [
                    'name'    => 'Digits',
                    'options' => [
                        'messages' => [
                            'notDigits'  => 'Chỉ chứa các ký tự số',
                        ]
                    ]
                ],
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => -1,
                        'messages' => [
                            'notGreaterThan'  => 'Vui lòng nhập số không âm',
                        ]
                    ],
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'card_class',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
    }
}
