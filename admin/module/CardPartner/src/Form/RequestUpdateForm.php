<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class RequestUpdateForm extends Form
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
            'name' => 'card_partner_id',
            'attributes' => [
                'id' => 'select_card_partner_id',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        
        $this->add([
            'type'  => 'Text',
            'name' => 'name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'vip_type',
            'attributes' => [
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'tax_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'tel',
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
            'type'  => 'Text',
            'name' => 'address',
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
            'name' => 'representative_man',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'orc_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'orc_po_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'orc_sale_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    public function addInputFilter()
    {
        $inputFilter = new InputFilter();
        
        $inputFilter->add([
            'name'     => 'card_partner_id',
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
                            'notGreaterThan'  => 'Vui lòng chọn khách hàng',
                        ]
                    ],
                ],
            ],
        ]);
        
        
        $inputFilter->add([
            'name'     => 'name',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],            
        ]);
        
        $inputFilter->add([
            'name'     => 'vip_type',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'tax_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'tel',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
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
            'name'     => 'address',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'invoice_address',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'representative_man',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'orc_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'orc_po_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
       
        $inputFilter->add([
            'name'     => 'orc_sale_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
       
        $this->setInputFilter($inputFilter);
    }
    
   
}

