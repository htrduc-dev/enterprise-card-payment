<?php
namespace Setting\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Setting\Validator\BusinessUnitCodeValidator;
use Setting\Validator\BusinessUnitTaxCodeValidator;

class BusinessUnitForm extends Form
{
    private $scenario;
    private $table = null;
    private $infoData = null;
    
    public function __construct($scenario = 'create', $table = null, $infoData = null)
    {
        parent::__construct();
        
        $this->scenario     = $scenario;
        $this->table        = $table;
        $this->infoData     = $infoData;
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        if ( $this->scenario == 'create' ) {
            $this->add([
                'type'  => 'Select',
                'name' => 'province_id',
                'attributes' => [
                    'class' => 'form-control',
                    'id' => 'province_id'
                ],
            ]);
        }
        
        
        $this->add([
            'type'  => 'Text',
            'name' => 'code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'short_name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'orc_name',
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
            'name' => 'tax_code',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'phone',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'fax',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    private function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        if ( $this->scenario == 'create' ) {
            $inputFilter->add([
                'name'     => 'province_id',
                'required' => true,
                'filters'  => [
                    ['name' => 'Int'],
                ],
                'validators' => [
                    [
                        'name'    => 'GreaterThan',
                        'options' => [
                            'min' => 0,
                            'messages' => [
                                'notGreaterThan'  => 'Vui lòng chọn đơn vị',
                            ]
                        ],
                    ],
                ],
            ]);
        }
        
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
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ],
                ],
                [
                    'name' => BusinessUnitCodeValidator::class,
                    'options' => [
                        'table'     => $this->table,
                        'infoData'  => $this->infoData
                    ],
                ],
            ],
        ]);
        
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
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'short_name',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'orc_name',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'address',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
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
            'name'     => 'tax_code',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
                [
                    'name' => BusinessUnitTaxCodeValidator::class,
                    'options' => [
                        'table'     => $this->table,
                        'infoData'  => $this->infoData
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'phone',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'fax',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
    }
}

