<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class CPContractForm extends Form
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
            'name' => 'partner_limit',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'balance',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'discount_id',
            'attributes' => [
                'class' => 'form-control',
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
      
        $this->add([
            'type'  => 'Number',
            'name' => 'statement_payment_duedate',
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
            'name'     => 'partner_limit',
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
        ]);
        
        $inputFilter->add([
            'name'     => 'discount_id',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'statement_payment_duedate',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
    }
}

