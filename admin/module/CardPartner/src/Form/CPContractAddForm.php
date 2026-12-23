<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class CPContractAddForm extends Form
{
    public function __construct()
    {
        parent::__construct();
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        $this->add([
            'type'  => 'Select',
            'name' => 'card_partner_id',
            'attributes' => [
                'id' => 'select_card_partner_id',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'card_type',
            'attributes' => [
                'class' => 'form-control',
            ],
            'options' => [
                'value_options' => [
                    '0' => 'Trả sau',
                    //'1' => 'Trả trước',
                ],
            ]
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'discount_id',
            'attributes' => [
                'id' => 'discount_id',
                'class' => 'form-control',
                'size' => 5
            ],
            'options' => [
                //'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'partner_limit',
            'attributes' => [
                'class' => 'form-control inputmask',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'balance',
            'attributes' => [
                'class' => 'form-control inputmask',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Number',
            'name' => 'statement_payment_duedate',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Number',
            'name' => 'physical_card_issued_free',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type' => 'Text',
            'name' => 'date_start',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'date_start',
                'placeholder' => 'dd-mm-yyyy',
            ],
        ]);
        
        $this->add([
            'type' => 'Text',
            'name' => 'date_expire',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'date_expire',
                'placeholder' => 'dd-mm-yyyy',
            ],
        ]);
        
        
        //---------------------- More Information
        $this->add([
            'type'  => 'Text',
            'name' => 'contract_code_cms',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'contract_code_taxi_card',
            'attributes' => [
                'class' => 'form-control',
            ],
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
                            'notGreaterThan'  => 'Vui lòng chọn khách hàng',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'card_type',
            'required' => true,
            'filters'  => [               
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'discount_id',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'partner_limit',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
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
                        'min' => 0,
                        'messages' => [
                            'notGreaterThan'  => 'Giá trị phải lớn hơn 0',
                        ]
                    ],
                ],
            ]
        ]);
        
        
        $inputFilter->add([
            'name'     => 'balance',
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
                            'notGreaterThan'  => 'Giá trị phải lớn hơn hoặc bằng 0',
                        ]
                    ],
                ],
            ]
        ]);
        
        $inputFilter->add([
            'name'     => 'statement_payment_duedate',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => -1,
                        'messages' => [
                            'notGreaterThan'  => 'Giá trị phải lớn hơn hoặc bằng 0',
                        ]
                    ],
                ],
            ]
        ]);
        
        $inputFilter->add([
            'name'     => 'physical_card_issued_free',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => -1,
                        'messages' => [
                            'notGreaterThan'  => 'Giá trị phải lớn hơn hoặc bằng 0',
                        ]
                    ],
                ],
            ]
        ]);
        
        $inputFilter->add([
            'name'     => 'date_start',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                [
                    'name' => 'DatetimeFormatter',
                    'options' => [
                        'format' => 'Y-m-d',
                    ]
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'date_expire',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                [
                    'name' => 'DatetimeFormatter',
                    'options' => [
                        'format' => 'Y-m-d',
                    ]
                ],
            ],
        ]);
        
        //---------------------- More Information
        $inputFilter->add([
            'name'     => 'contract_code_cms',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contract_code_taxi_card',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
    }
}

