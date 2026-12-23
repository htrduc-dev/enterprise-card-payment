<?php
namespace Account\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class ChangePassForm extends Form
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
            'type'  => 'Password',
            'name' => 'old_password',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'old_password'
            ],
        ]);
        
        $this->add([
            'type'  => 'Password',
            'name' => 'new_password',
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
                'id' => 'confirm_password'
            ],
        ]);
        
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        
        $inputFilter->add([
            'name'     => 'old_password',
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
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'new_password',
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
                    'name' => 'Regex',
                    'options' => [
                        'pattern' => '/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9]).*$/',
                        'messages' => [
                            'regexNotMatch' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa 1, chữ thường và 1 số'
                        ]
                    ]
                ],
                [
                    'name'    => 'StringLength',
                    'options' => [
                        'min' => 6,
                        'max' => 32,
                        'messages' => [
                            'stringLengthTooShort'  => 'Mật khẩu phải lớn hơn hoặc bằng 6 ký tự',
                            'stringLengthTooLong'   => 'Mật khẩu phải nhỏ hơn hoặc bằng 32 ký tự'
                        ]
                    ],
                ],
            ],
        ]);
        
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
                        'token' => 'new_password',
                        'messages' => [
                            'notSame' => 'Xác nhận mật khẩu không đúng'
                        ]
                    ],
                ],
            ],
        ]);
        
        
        $this->setInputFilter($inputFilter);
    }
}

