<?php

namespace HeadOffice\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class CardWarehouseForm extends Form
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
            'name' => 'name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);

        $this->add([
            'type'  => 'Text',
            'name' => 'code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);

        $this->add([
            'type'  => 'Select',
            'name' => 'card_gift',
            'attributes' => [
                'class' => 'form-control'
            ],
            'options' => [
                'value_options' => [
                    '0' => 'Thẻ thường',
                    '1' => 'Thẻ quà tặng',
                ],
            ],
        ]);

        $this->add([
            'type'  => 'Number',
            'name' => 'number_of_card',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => '0'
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

    private function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);

        $inputFilter->add([
            'name'     => 'name',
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
            'name'     => 'code',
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


    }
}