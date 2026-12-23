<?php
namespace Card\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class PayOfflineForm extends Form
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
            'name' => 'trans_id',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'card_number',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'taxi_code',
            'attributes' => [
                'class' => 'form-control'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'driver_code',
            'attributes' => [
                'class' => 'form-control'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'amount',
            'attributes' => [
                'class' => 'form-control inputmask',
                'value' => 0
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
        
        /*
        $inputFilter->add([
            'name'     => 'trans_id',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        */
        
        
        $inputFilter->add([
            'name'     => 'trans_id',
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
                            'notGreaterThan'  => 'Giá trị phải lớn hơn 0',
                        ]
                    ],
                ],
            ],
        ]);
        
        
        $inputFilter->add([
            'name'     => 'card_number',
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
            'name'     => 'taxi_code',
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
            'name'     => 'driver_code',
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
            'name'     => 'amount',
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
                        'min' => 5000,
                        'max' => 5000000,
                        'messages' => [
                            'valueNotNumeric'  => 'Số tiền thanh toán phải từ 5000 đến 5000000',
                        ]
                    ],
                ],
            ],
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

