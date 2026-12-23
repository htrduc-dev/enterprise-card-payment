<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class ContractReqUpdForm extends Form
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
            'type'  => 'Text',
            'name' => 'contract_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        
        $this->add([
            'type'  => 'Select',
            'name' => 'discount_id',
            'attributes' => [
                'id' => 'discount_id',
                'class' => 'form-control',
            ],
            'options' => [
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'limit',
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
            'type'  => 'Text',
            'name' => 'notes',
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
            'name'     => 'contract_code',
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
                ]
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
            'name'     => 'limit',
            'required' => false,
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
            /*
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
            */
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
            /*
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
            */
        ]);
        
        $inputFilter->add([
            'name'     => 'notes',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
    }
}

