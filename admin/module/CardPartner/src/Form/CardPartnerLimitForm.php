<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class CardPartnerLimitForm extends Form
{
    public function __construct()
    {
        // Define form name
        parent::__construct('frmCardPartnerLimit');
        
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
            'type'  => 'Text',
            'name' => 'amount_limit',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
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
            'name'     => 'amount_limit',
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
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => 1000,
                        'messages' => [
                            'notGreaterThan'  => 'Số tiền thanh toán không hợp lệ',
                        ]
                    ],
                ],
            ]
        ]);
    }
    
    
}

