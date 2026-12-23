<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class CardPartnerPayForm extends Form
{
    
    private $iMaxAmount = 0;
    
    public function __construct($iMaxAmount)
    {
        // Define form name
        parent::__construct('frmPayment');
        
        $this->iMaxAmount        = $iMaxAmount;
        
        $this->setAttributes(array(
            'method' => 'post',
            'class' => 'form-horizontal',
        ));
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
            'name' => 'statement_id',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'select_statement_id',
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'amount',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'note',
            'attributes' => [
                'class' => 'form-control',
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
    
    public function addInputFilter()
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
            'name'     => 'statement_id',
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
                            'notGreaterThan'  => 'Vui lòng chọn thông tin hóa đơn',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'amount',
            'required' => true,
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
                    'name'    => 'Between',
                    'options' => [
                        'min' => 1,
                        'max' => $this->iMaxAmount,
                        'messages' => [
                            'notBetween'  => 'Số tiền thanh toán phải lớn hơn 0 và nhỏ hơn hoặc bằng %max%',
                        ]
                    ],
                ],
            ]
        ]);
        
        $inputFilter->add([
            'name'     => 'note',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
    }
}

