<?php
namespace Airtime\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class TopupForm extends Form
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
            'name' => 'merchant_id',
            'attributes' => [
                'id' => 'merchant_id',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'airtime_money',
            'attributes' => [
                'class' => 'form-control inputmask',
                'id' => 'input-airtime-money',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'discount',
            'attributes' => [
                'class' => 'form-control inputmask',
                'id' => 'input-discount',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'deposit_money',
            'attributes' => [
                'class' => 'form-control inputmask',
                'id' => 'input-deposit-money',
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
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'merchant_id',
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
            'name'     => 'airtime_money',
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
            'name'     => 'discount',
            'required' => true,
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
            'name'     => 'deposit_money',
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
            'name'     => 'note',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        
    }
}

