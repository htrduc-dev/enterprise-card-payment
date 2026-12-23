<?php

namespace Account\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class ForgetPasswordForm extends Form
{
    public function __construct()
    {
        // Define form name
        parent::__construct('frmForgetPassword');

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
                'class' => 'form-control form-control-user',
                'placeholder' => 'Tên đăng nhập'
            ],
        ]);

        $this->add(array(
            'type'  => 'captcha',
            'name' => 'captcha',
            'attributes' => [
                'class' => 'form-control ',
                'style' => 'display:inline-block !important; font-size:0.8rem; margin-top:10px;border-radius: 10rem; padding:16px ',
                'placeholder' => 'Mã captcha'
            ],
            'options' => array(
                'captcha' => array(
                    'class' => 'image',
                    'style' => 'color: red',
                    'imgDir' => './public/img/captcha',
                    'suffix' => '.png',
                    'imgUrl' => '/img/captcha/',
                    'imgAlt' => 'CAPTCHA Image',
                    'font'   =>  $_SERVER['DOCUMENT_ROOT'].'/fonts/arial.ttf',
                    'fsize'  => 18 ,
                    'width'  => 120,
                    'height' => 50,
                    'expiration' => 1800,
                    'dotNoiseLevel' => 2,
                    'lineNoiseLevel' => 2,
                    'wordlen' => 5,
                    'messages' => array(
                        'badCaptcha' => 'Mã captcha không đúng'
                    )
                ),
                 'attributes' => [
                    'class' => 'red',
                 ]
            ),

        ));

        $this->add([
            'type'  => 'csrf',
            'name' => 'csrf',
            'options' => [
                'csrf_options' => [
                    'timeout' => 1200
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
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => [
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        ]
                    ]
                ],
            ],
        ]);

        $this->setInputFilter($inputFilter);
    }
}
