<?php
namespace Setting\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class DiscountDetailForm extends Form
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
            'name' => 'discount_id',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'limit_up',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => '0'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'limit_down',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => '0'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'discount_rate',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => '0'
            ],
        ]);
        
        $this->add([
            'type'  => 'Number',
            'name' => 'ordering',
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
            'name'     => 'discount_id',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'limit_up',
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
            'name'     => 'limit_down',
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
            'name'     => 'discount_rate',
            'required' => true,
            'filters'  => [
                [
                    'name' => 'NumberFormat',
                    'options' => ['locale' => 'en_US',]
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'status',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'ordering',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
    }
}

