<?php
namespace Card\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class CardAddForm extends Form
{
    
    private $card_type;
    
    public function __construct($card_type = 0)
    {
        parent::__construct();
        
        $this->card_type = $card_type;
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        $this->add([
            'type'  => 'select',
            'name' => 'card_partner_id',
            'attributes' => [
                'id' => 'card_partner_id',
                'class' => 'form-control',
            ],
            'options' => [
                'disable_inarray_validator' => true,
                'empty_option' => '-- Chọn --',
            ]
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'customer_code',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => true
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'customer_name',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => true,
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'contract_code',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => true
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'address',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => true
            ],
        ]);
        
        $this->add([
            'type'  => 'select',
            'name' => 'card_batch_id',
            'attributes' => [
                'id' => 'card_batch_id',
                'class' => 'form-control',
            ],
            'options' => [
                'disable_inarray_validator' => true,
                'empty_option' => '-- Chọn lô thẻ --',
            ]
        ]);
        
        $this->add([
            'type'  => 'Number',
            'name' => 'issue_number',
            'attributes' => [
                'class' => 'form-control',
                'value' => 1
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'mobile',
            'attributes' => [
                'class' => 'form-control'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'card_name',
            'attributes' => [
                'class'         => 'form-control',
                'maxlength'     => '18',
                'style'         => 'text-transform: uppercase',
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
            'name' => 'card_pin',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => '6 ký tự'
            ],
        ]);
        
        
        if ( $this->card_type == 0 ) {
            
            $this->add([
                'type'  => 'Text',
                'name' => 'card_limit',
                'attributes' => [
                    'class' => 'form-control number-format',
                    'placeholder' => 0
                ],
            ]);
            
            $this->add([
                'type'  => 'Text',
                'name' => 'card_limit_day',
                'attributes' => [
                    'class' => 'form-control number-format',
                    'placeholder' => 0
                ],
            ]);
            
        }
        elseif ( $this->card_type == 1 ) {
            
            $this->add([
                'type'  => 'Text',
                'name' => 'balance',
                'attributes' => [
                    'class' => 'form-control number-format',
                    'placeholder' => 0
                ],
            ]);
            
        }
        
        $this->add([
            'type'  => 'Select',
            'name' => 'card_class',
            'attributes' => [
                'class' => 'form-control',
                'value' => '1'
            ],
        ]);
        
        $this->add([
            'type'  => 'Hidden',
            'name' => 'card_partner_limit',
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'card_partner_id',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => 0,
                        'messages' => [
                            'notGreaterThan'  => 'Vui lòng chọn đối tác',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'customer_code',
            'required' => true,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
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
            'name'     => 'customer_name',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contract_code',
            'required' => true,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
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
            'name'     => 'address',
            'required' => true,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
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
            'name'     => 'card_batch_id',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'issue_number',
            'required' => true,
            'filters'  => [
                [
                    'name' => 'NumberFormat',
                    'options' => ['locale' => 'en_US']
                ],
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
                [
                    'name'    => 'Between',
                    'options' => [
                        'min' => 1,
                        'max' => 100,
                        'messages' => [
                            'valueNotNumeric'  => 'Số lượng phát hành phải từ 1 đến 100',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'mobile',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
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
                    'name' => 'Regex',
                    'options' => [
                        'pattern' => '/(0)+([0-9]{9,10})\b/',
                        'messages' => [
                            'regexNotMatch' => 'Số điện thoại không đúng định dạng'
                        ]
                    ]
                ],
            ]
        ]);
        
        $inputFilter->add([
            'name'     => 'card_name',
            'required' => true,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
                ['name' => 'StringToUpper'],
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
            'name'     => 'card_pin',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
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
        
        
        if ( $this->card_type == 0 ) {
            
            $inputFilter->add([
                'name'     => 'card_limit',
                'required' => false,
                'filters'  => [
                    [
                        'name' => 'NumberFormat',
                        'options' => ['locale' => 'en_US'],
                    ],
                    ['name' => 'ToInt'],
                ],
                'validators' => [
                    [
                        'name'    => 'GreaterThan',
                        'options' => [
                            'min' => -1,
                            'messages' => [
                                'notGreaterThan'  => 'Hạn mức phải lớn hơn 0',
                            ]
                        ],
                    ],
                    [
                        'name' => 'Callback',
                        'options' => [
                            'messages' => [
                                \Laminas\Validator\Callback::INVALID_VALUE => 'Hạn mức tháng không được lớn hơn hạn mức của doanh nghiệp',
                            ],
                            'callback' => function ($value, $context = array()) {
                                $oFilterNumber  = new \Laminas\I18n\Filter\NumberFormat("en_US");
                                $iPartnerLimit  = $oFilterNumber->filter($context['card_partner_limit']);
                                if ( $value > $iPartnerLimit ) {
                                    return false;
                                }
                                else {
                                    return true;
                                }
                            },
                        ]
                    ]
                ],
            ]);
            
            $inputFilter->add([
                'name'     => 'card_limit_day',
                'required' => false,
                'filters'  => [
                    [
                        'name' => 'NumberFormat',
                        'options' => array(
                            'locale' => 'en_US',
                        ),
                    ],
                    ['name' => 'ToInt'],
                ],
                'validators' => [
                    [
                        'name'    => 'GreaterThan',
                        'options' => [
                            'min' => -1,
                            'messages' => [
                                'notGreaterThan'  => 'Hạn mức phải lớn hơn 0',
                            ]
                        ],
                    ],
                    [
                        'name' => 'Callback',
                        'options' => [
                            'messages' => [
                                \Laminas\Validator\Callback::INVALID_VALUE => 'Hạn mức ngày không được lớn hơn hạn mức tháng',
                            ],
                            'callback' => function ($value, $context = array()) {
                                $oFilterNumber  = new \Laminas\I18n\Filter\NumberFormat("en_US");
                                $iCardLimit     = $oFilterNumber->filter($context['card_limit']);
                                if ( $value > $iCardLimit ) {
                                    return false;
                                }
                                else {
                                    return true;
                                }
                            },
                        ]
                    ]
                ],
            ]);
            
        }
        elseif ( $this->card_type == 1 ) {
            
            $inputFilter->add([
                'name'     => 'balance',
                'required' => false,
                'filters'  => [
                    [
                        'name' => 'NumberFormat',
                        'options' => ['locale' => 'en_US'],
                    ],
                    ['name' => 'ToInt'],
                ],
                'validators' => [
                    [
                        'name'    => 'GreaterThan',
                        'options' => [
                            'min' => -1,
                            'messages' => [
                                'notGreaterThan'  => 'Số dư thẻ phải lớn hơn 0',
                            ]
                        ],
                    ],
                ],
            ]);
            
        }
        
        
        
        $inputFilter->add([
            'name'     => 'card_class',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'card_partner_limit',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
    }
}

