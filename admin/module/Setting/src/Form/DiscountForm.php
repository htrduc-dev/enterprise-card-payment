<?php
namespace Setting\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class DiscountForm extends Form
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
            'type'  => 'Number',
            'name' => 'ordering',
            'attributes' => [
                'class' => 'form-control',
                'value' => '0'
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'type',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'status',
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
            'name'     => 'name',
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
            'name'     => 'ordering',
            'required' => true,
            'filters'  => [
                [
                    'name' => 'NumberFormat',
                    'options' => ['locale' => 'en_US',]
                ],
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'type',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'status',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
    }
}

