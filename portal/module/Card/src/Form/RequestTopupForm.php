<?php

namespace Card\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class RequestTopupForm extends Form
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
            'type' => 'Text',
            'name' => 'topup_amount',
            'attributes' => [
                'class' => 'form-control inputmask',
            ],
        ]);

        $this->add([
            'type'  => 'Select',
            'name' => 'discount_prepaid_id',
            'attributes' => [
                'class' => 'form-control'
            ],
        ]);


        $this->add([
            'type' => 'Text',
            'name' => 'payment_amount',
            'attributes' => [
                'class' => 'form-control inputmask',
                'readonly' => true
            ],
        ]);


        $this->add([
            'type'  => 'Text',
            'name' => 'note',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);


        //-- Start info invoice
        $this->add([
            'type' => 'Checkbox',
            'name' => 'invoice',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'enableInfoInvoice',
            ],
            'options' => [
                'checked_value' => '1',
                'unchecked_value' => '0',
                'use_hidden_element' => false,
            ],
        ]);
        $this->add([
            'type'  => 'Text',
            'name' => 'invoice_name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        $this->add([
            'type'  => 'Text',
            'name' => 'invoice_tax_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        $this->add([
            'type'  => 'Text',
            'name' => 'invoice_address',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        $this->add([
            'type'  => 'Text',
            'name' => 'invoice_phone',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        $this->add([
            'type'  => 'Text',
            'name' => 'invoice_email',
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
            'name'     => 'topup_amount',
            'required' => true,
            'filters'  => [
                [
                    'name' => 'NumberFormat',
                    'options' => ['locale' => 'en_US'],
                ],
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => 0,
                        'messages' => [
                            'notGreaterThan'  => 'Hạn mức phải lớn hơn 0',
                        ]
                    ],
                ],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'discount_prepaid_id',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);

        $inputFilter->add([
            'name'     => 'payment_amount',
            'required' => true,
            'filters'  => [
                [
                    'name' => 'NumberFormat',
                    'options' => ['locale' => 'en_US'],
                ],
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => 0,
                        'messages' => [
                            'notGreaterThan'  => 'Hạn mức phải lớn hơn 0',
                        ]
                    ],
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


        //-- Start info invoice
        $inputFilter->add([
            'name'     => 'invoice',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        $inputFilter->add([
            'name'     => 'invoice_name',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        $inputFilter->add([
            'name'     => 'invoice_tax_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        $inputFilter->add([
            'name'     => 'invoice_address',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        $inputFilter->add([
            'name'     => 'invoice_phone',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        $inputFilter->add([
            'name'     => 'invoice_email',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);

    }
}