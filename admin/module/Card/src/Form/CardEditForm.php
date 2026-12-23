<?php
namespace Card\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class CardEditForm extends Form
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
            'name' => 'mobile',
            'attributes' => [
                'class' => 'form-control'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'card_name',
            'attributes' => [
                'class'         => 'form-control',
                'maxlength'     => '30',
                'style'         => 'text-transform: uppercase',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'expiry_date',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'to-date',
            ],
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'mobile',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'card_name',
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
            'name'     => 'expiry_date',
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
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
            ],
        ]);
        
    }
}

