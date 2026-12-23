<?php

namespace Card\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class GiveAwayForm extends Form
{
    public function __construct()
    {
        parent::__construct();

        $this->addElements();
        //$this->addInputFilter();
    }

    protected function addElements()
    {

        $this->add([
            'type'  => 'Text',
            'name' => 'phone',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);


        $this->add([
            'type'  => 'Text',
            'name' => 'email',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);

        $this->add([
            'type' => 'Checkbox',
            'name' => 'type',
            'attributes' => [
                'class' => 'form-check-input',
                'id' => 'typeCheckOther',
            ],
            'options' => [
                'checked_value' => '1',
                'unchecked_value' => '0',
                'use_hidden_element' => false,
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
            'name'     => 'phone',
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
            'name'     => 'email',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'type',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);

    }
}