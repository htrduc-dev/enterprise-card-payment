<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class CardPartnerChangePassForm extends Form
{
    public function __construct()
    {
        // Define form name
        parent::__construct('change-password');
        
        // Set POST method for this form
        $this->setAttribute('method', 'post');
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        $this->add([
            'type'  => 'password',
            'name' => 'new_password',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'new_password'
            ],
        ]);
        
        $this->add([
            'type'  => 'password',
            'name' => 'confirm_password',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'confirm_password'
            ],
        ]);
        
        // Add the CSRF field
        $this->add([
            'type' => 'csrf',
            'name' => 'csrf',
            'options' => [
                'csrf_options' => [
                    'timeout' => 600
                ]
            ],
        ]);
        
        
    }
    
    protected function addInputFilter()
    {
        // Create main input filter
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'new_password',
            'required' => true,
            'filters'  => [
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => [
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        ]
                    ]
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
                [
                    'name'    => 'StringLength',
                    'options' => [
                        'min' => 6,
                        'max' => 24,
                        'messages' => [
                            'stringLengthTooShort' => 'Mật khẩu từ 6 đến 24 ký tự.',
                            'stringLengthTooLong' => 'Mật khẩu từ 6 đến 24 ký tự.',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'confirm_password',
            'required' => true,
            'error_message' => 'Xác nhận mật khẩu không đúng',
            'filters'  => [
            ],
            'validators' => [
                [
                    'name'    => 'Identical',
                    'options' => [
                        'token' => 'new_password',
                    ],
                ],
            ],
        ]);
        
        
    } 
}

