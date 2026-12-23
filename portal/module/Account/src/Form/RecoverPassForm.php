<?php

namespace Account\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;

class RecoverPassForm extends Form
{
    public function __construct()
    {
        parent::__construct('frmRecoverPass');

        $this->addElements();
        $this->addInputFilter();
    }

    protected function addElements()
    {

        $this->add([
            'type'  => 'Password',
            'name' => 'new_password',
            'attributes' => [
                'class' => 'form-control form-control-user',
                'placeholder' => 'Mật khẩu mới'
            ],
        ]);

        $this->add([
            'type'  => 'Password',
            'name' => 'confirm_password',
            'attributes' => [
                'class' => 'form-control form-control-user',
                'placeholder' => 'Xác nhận mật khẩu'

            ],
        ]);


        $this->add([
            'type'  => 'csrf',
            'name' => 'csrf',
            'options' => [
                'csrf_options' => [
                    'timeout' => 600
                ]
            ],
        ]);    }

    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();

        $inputFilter->add([
            'name'     => 'new_password',
            'required' => true,
            'filters'  => [],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin.']
                    ]
                ],
                [
                    'name'    => 'StringLength',
                    'options' => [
                        'min' => 6,
                        'max' => 32,
                        'messages' => [
                            'stringLengthTooShort'  => 'Mật khẩu phải lớn hơn hoặc bằng 6 ký tự.',
                            'stringLengthTooLong'   => 'Mật khẩu phải nhỏ hơn hoặc bằng 32 ký tự.'
                        ]
                    ],
                ],
                [
                    'name' => 'Regex',
                    'options' => [
                        'pattern' => '/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*\-\+]).*$/',
                        'messages' => [
                            'regexNotMatch' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt.'
                        ]
                    ]
                ],

            ],
        ]);

        $inputFilter->add([
            'name'     => 'confirm_password',
            'required' => true,
            'filters'  => [],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin.']
                    ]
                ],
                [
                    'name'    => 'Identical',
                    'options' => [
                        'token' => 'new_password',
                        'messages' => [
                            'notSame' => 'Xác nhận mật khẩu không đúng.'
                        ]
                    ],
                ],
            ],
        ]);


        $this->setInputFilter($inputFilter);
    }
}
