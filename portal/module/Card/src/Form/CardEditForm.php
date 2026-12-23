<?php

namespace Card\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;
use Card\Validator\CardMobileValidator;

class CardEditForm extends Form
{
    private $cardInfoTable = null;
    private $infoData = null;
    private $aFilter = null;

    public function __construct($cardInfoTable = null, $infoData = null, $aFilter = null)
    {
        parent::__construct();

        $this->cardInfoTable = $cardInfoTable;
        $this->infoData = $infoData;
        $this->aFilter = $aFilter;

        $this->addElements();
        $this->addInputFilter();
    }

    protected function addElements()
    {

        if ( (int)$this->infoData['staff_id'] <= 0 ) {
            $this->add([
                'type'  => 'text',
                'name' => 'mobile',
                'attributes' => [
                    'class' => 'form-control',
                ],
            ]);
        }
        

        $this->add([
            'type'  => 'text',
            'name' => 'card_name',
            'attributes' => [
                'class' => 'form-control',
                'style' => 'text-transform: uppercase',

            ],
        ]);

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

    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);

        if ( (int)$this->infoData['staff_id'] <= 0 ) {
            
            $inputFilter->add([
                'name'     => 'mobile',
                'required' => true,
                'filters'  => [
                    ['name' => 'StringTrim'],
                    ['name' => 'StripTags'],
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
                        'name' => CardMobileValidator::class,
                        'options' => [
                            'table'     => $this->cardInfoTable,
                            'aFilter'   => $this->aFilter,
                        ],
                    ],
                    [
                        'name' => 'Regex',
                        'options' => [
                            'pattern' => '/(0)+([0-9]{9,10})\b/',
                            'messages' => [
                                'regexNotMatch' => 'Số điện thoại không đúng định dạng'
                            ]
                        ]
                    ],
                ],
            ]);
            
        }

        $inputFilter->add([
            'name'     => 'card_name',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
                ['name' => 'StringToUpper'],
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
    }
}
