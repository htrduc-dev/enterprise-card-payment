<?php
namespace Setting\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Setting\Validator\MerchantCodeValidator;

class MerchantForm extends Form
{
    private $table = null;
    private $infoData = null;
    
    public function __construct($table = null, $infoData = null)
    {
        parent::__construct();
        
        $this->table        = $table;
        $this->infoData     = $infoData;
        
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
        
        /*
        $this->add([
            'type'  => 'Text',
            'name' => 'merchant_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        */
        
        $this->add([
            'type'  => 'Text',
            'name' => 'voucher_max_price',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'voucher_max_num',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'vbatch_max_price',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'voucher_max_of_day',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'voucher_max_of_month',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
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
        
        /*
        $inputFilter->add([
            'name'     => 'merchant_code',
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
                [
                    'name' => MerchantCodeValidator::class,
                    'options' => [
                        'table' => $this->table,
                        'infoData' => $this->infoData
                    ],
                ],
            ],
        ]);
        */
        
        $inputFilter->add([
            'name'     => 'voucher_max_price',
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
        ]);
        
        $inputFilter->add([
            'name'     => 'voucher_max_num',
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
        ]);
        
        $inputFilter->add([
            'name'     => 'vbatch_max_price',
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
        ]);
       
        $inputFilter->add([
            'name'     => 'voucher_max_of_day',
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
        ]);
        
        $inputFilter->add([
            'name'     => 'voucher_max_of_month',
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
        ]);
    }
}

