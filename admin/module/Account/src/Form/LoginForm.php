<?php
namespace Account\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class LoginForm extends Form
{
    public function __construct()
    {
        // Define form name
        parent::__construct('frmLogin');
        
        // Set POST method for this form
        $this->setAttribute('method', 'post');
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        $this->add([
            'type'  => 'Text',
            'name' => 'username',
            'attributes' => [
                'class' => 'form-control pl-15 bg-transparent',
                'placeholder' => 'Tên đăng nhập'
            ],
        ]);
        
        $this->add([
            'type'  => 'Password',
            'name' => 'password',
            'attributes' => [
                'class' => 'form-control pl-15 bg-transparent',
                'placeholder' => 'Mật khẩu',
                'id' => 'input-password'
            ],
        ]);
        
        $this->add([
            'type'  => 'Checkbox',
            'name' => 'remember_me',
            'attributes' => [
                'id' => 'basic_checkbox_1',
            ],
            'options' => [
                'label' => 'Remember me',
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
    
    private function addInputFilter()
    {
        $inputFilter = new InputFilter();
        
        $inputFilter->add([
            'name'     => 'username',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'password',
            'required' => true,
            'filters'  => [
            ],
            'validators' => [
                [
                    'name'    => 'StringLength',
                    'options' => [
                        'min' => 6,
                        'max' => 64
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'remember_me',
            'required' => false,
            'filters'  => [
            ],
            'validators' => [
                [
                    'name'    => 'InArray',
                    'options' => [
                        'haystack' => [0, 1],
                    ]
                ],
            ],
        ]);
        
        
        $this->setInputFilter($inputFilter);
    }
}

