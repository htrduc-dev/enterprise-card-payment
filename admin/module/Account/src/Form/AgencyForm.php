<?php
namespace Account\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Account\Validator\AgencyExistsValidator;
use Account\Validator\AgencyPhoneValidator;

class AgencyForm extends Form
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
        $this->add([
            'type'  => 'Text',
            'name' => 'fullname',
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
            'name' => 'email',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        if ($this->scenario == 'create') {
            $this->add([
                'type'  => 'Text',
                'name' => 'username',
                'attributes' => [
                    'class' => 'form-control',
                ],
            ]);
            
            $this->add([
                'type'  => 'Password',
                'name' => 'password',
                'attributes' => [
                    'class' => 'form-control',
                    'id' => 'new_password'
                ],
            ]);
            
            $this->add([
                'type'  => 'Password',
                'name' => 'confirm_password',
                'attributes' => [
                    'class' => 'form-control',
                ],
            ]);
        }
        
        $this->add([
            'type'  => 'Select',
            'name' => 'role_id',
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
        
        $this->add([
            'type'  => 'Text',
            'name' => 'note',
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
        
        $inputFilter->add([
            'name'     => 'fullname',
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
            'name'     => 'phone',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            /*
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
                [
                    'name' => AgencyPhoneValidator::class,
                    'options' => [
                        'table' => $this->table,
                        'infoData' => $this->infoData
                    ],
                ],
            ],
            */
        ]);
        
        
        $inputFilter->add([
            'name'     => 'email',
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
        
        if ($this->scenario == 'create') {
            $inputFilter->add([
                'name'     => 'username',
                'required' => true,
                'filters'  => [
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
                        'name' => 'StringLength',
                        'options' => [
                            'min' => 8,
                            'max' => 30,
                            'messages' => [
                                'stringLengthTooShort' => 'Tên đăng nhập từ 8 đến 30 ký tự.',
                                'stringLengthTooLong' => 'Tên đăng nhập từ 8 đến 30 ký tự.',
                            ]
                        ]
                    ],
                    [
                        'name' => 'Regex',
                        'options' => [
                            'pattern' => '/^[a-z0-9]+(?:[@_.][a-z0-9]+)*$/',
                            'messages' => [
                                'regexNotMatch' => 'Tên đăng nhập bắt đầu băng các chữ thường hoặc số, chỉ chứa các chữ thường, số và ký tự đặc biệt ._'
                            ]
                        ]
                    ],
                    [
                        'name' => AgencyExistsValidator::class,
                        'options' => [
                            'table' => $this->table,
                            'infoData' => $this->infoData
                        ],
                    ],
                ],
            ]);
            
            $inputFilter->add([
                'name'     => 'password',
                'required' => true,
                'filters'  => [
                ],
                'validators' => [
                    [
                        'name' => 'NotEmpty',
                        'options' => [
                            'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                        ]
                    ],
                    [
                        'name'    => 'StringLength',
                        'options' => [
                            'min' => 6,
                            'max' => 64,
                            'messages' => [
                                'stringLengthTooShort' => 'Tên đăng nhập từ 6 đến 64 ký tự.',
                                'stringLengthTooLong' => 'Tên đăng nhập từ 6 đến 64 ký tự.',
                            ]
                        ],
                    ],
                    [
                        'name' => 'Regex',
                        'options' => [
                            'pattern' => '/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9]).*$/',
                            'messages' => [
                                'regexNotMatch' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường và 1 số'
                            ]
                        ]
                    ],
                ],
            ]);
            
            // Add input for "confirm_password" field
            $inputFilter->add([
                'name'     => 'confirm_password',
                'required' => true,
                'filters'  => [
                ],
                'validators' => [
                    [
                        'name' => 'NotEmpty',
                        'options' => [
                            'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                        ]
                    ],
                    [
                        'name'    => 'Identical',
                        'options' => [
                            'token' => 'password',
                        ],
                    ],
                ],
            ]);
        }
        
        
        $inputFilter->add([
            'name'     => 'role_id',
            'required' => true,
            'filters'  => [
                ['name' => 'Int'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'status',
            'required' => true,
            'filters'  => [
                ['name' => 'Int'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'note',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],            
        ]);
    } 
}

