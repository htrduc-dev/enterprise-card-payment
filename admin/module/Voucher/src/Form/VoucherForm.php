<?php
namespace Voucher\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class VoucherForm extends Form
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
            'name' => 'campaign_name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'balance',
            'attributes' => [
                'class' => 'form-control number-format',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'number',
            'attributes' => [
                'class' => 'form-control number-format',
            ],
        ]);
        
        $this->add([
            'type' => 'Text',
            'name' => 'start_date',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'start_date',
                'placeholder' => 'dd-mm-yyyy',
            ],
        ]);
        
        $this->add([
            'type' => 'Text',
            'name' => 'end_date',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'end_date',
                'placeholder' => 'dd-mm-yyyy',
            ],
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'campaign_name',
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
            'name'     => 'balance',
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
            'validators'  => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
                [
                    'name' => 'Between',
                    'options' => array (
                        'min' => 10000,
                        'max' => 1000000,
                        'messages' => array('notBetween' => 'Mệnh giá phát hành từ %min% đến %max%')
                    )
                ]
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'number',
            'required' => true,
            'filters' => [
                [
                    'name' => 'NumberFormat',
                    'options' => array(
                        'locale' => 'en_US',
                    ),
                ],
                ['name' => 'ToInt'],
            ],
            'validators'  => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
                [
                    'name' => 'Between',
                    'options' => array (
                        'min' => 1,
                        'max' => 100,
                        'messages' => array('notBetween' => 'Số lượng phát hành từ %min% đến %max%')
                    )
                ]
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'start_date',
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
        ]);
        
        $inputFilter->add([
            'name'     => 'end_date',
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
        ]);
    }
}

