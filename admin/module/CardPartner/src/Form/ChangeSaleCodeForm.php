<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class ChangeSaleCodeForm extends Form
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
            'name' => 'from_agency_id',
            'attributes' => [
                'id' => 'from_agency_id',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Tìm nhân viên ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'to_agency_id',
            'attributes' => [
                'id' => 'to_agency_id',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Tìm nhân viên ---',
                'disable_inarray_validator' => true,
            ]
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
            'name'     => 'from_agency_id',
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
                            'notGreaterThan'  => 'Vui lòng chọn nhân viên',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'to_agency_id',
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
                            'notGreaterThan'  => 'Vui lòng chọn nhân viên',
                        ]
                    ],
                ],
                [
                    'name' => 'Callback',
                    'options' => [
                        'messages' => [
                            \Laminas\Validator\Callback::INVALID_VALUE => 'Vui lòng chọn nhân viên khác',
                        ],
                        'callback' => function ($value, $context = array()) {
                            $value  = (int)$value;
                            if ( $value > 0 ) {
                                if ( $value == $context['from_agency_id'] ) {
                                    return false;
                                }
                            }
                            return true;
                           
                        },
                    ]
                ],
                
            ],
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

