<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;
use CardPartner\Validator\CardPartnerExistsValidator;
use CardPartner\Validator\CardPartnerTaxCodeValidator;
use CardPartner\Validator\CardPartnerCodeTypeValidator;

class CardPartnerAddForm extends Form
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
        
        $this->add([
            'type'  => 'Select',
            'name' => 'partner_type',
            'attributes' => [
                'class' => 'form-control',
                'id' => 'frm-select-partner-type'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'partner_code_type',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'parent_id',
            'attributes' => [
                'id' => 'frmupdate_card_partner_parent',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Tìm doanh nghiệp ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'vip_type',
            'attributes' => [
                'class' => 'form-control'
            ],
            'options' => [
                'value_options' => [
                    '0' => 'Khách hàng thường',
                    '1' => 'Khách VIP',
                ],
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
            'name' => 'email',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'agency_followup',
            'attributes' => [
                'id' => 'select_agency_followup',
                'class' => 'form-control'
            ],
            'options' => [
                'empty_option' => '--- Chọn nhân viên ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        /*
        $this->add([
            'type'  => 'Text',
            'name' => 'partner_username',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => true
            ],
        ]);
        
        $this->add([
            'type'  => 'Password',
            'name' => 'partner_pass',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Password',
            'name' => 'confirm_password',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        */
        
        
        //---------------- More Information
        $this->add([
            'type'  => 'Text',
            'name' => 'representative_man',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'business_areas_id',
            'attributes' => [
                'class' => 'form-control',
            ],
            'options' => [
                'empty_option' => '--- Chọn ---',
                'disable_inarray_validator' => true,
            ]
        ]);
        
        $this->add([
            'type'  => 'Number',
            'name' => 'partner_scale',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => '0'
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'contact_name',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'contact_phone',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'contact_email',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'contact_mail',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'bank_account',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        
        //---------------------- Oracle Data
        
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
            'name' => 'orc_business_unit',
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
        
        //---------------------- CMS Data
        $this->add([
            'type'  => 'Text',
            'name' => 'cms_customer_code',
            'attributes' => [
                'class' => 'form-control',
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
                ]
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'partner_type',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'partner_code_type',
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
                    'name' => CardPartnerCodeTypeValidator::class,
                    'options' => [
                        'table' => $this->table,
                        'infoData' => $this->infoData,
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'parent_id',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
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
            'name'     => 'tel',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => array(
                array(
                    'name' => 'NotEmpty',
                    'options' => array(
                        'messages' => array(
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        )
                    )
                ),
            ),
        ]);
        
        $inputFilter->add([
            'name'     => 'address',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => array(
                array(
                    'name' => 'NotEmpty',
                    'options' => array(
                        'messages' => array(
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        )
                    )
                ),
            ),
        ]);
        
        $inputFilter->add([
            'name'     => 'invoice_address',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => array(
                array(
                    'name' => 'NotEmpty',
                    'options' => array(
                        'messages' => array(
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        )
                    )
                ),
            ),
        ]);
        
        $inputFilter->add([
            'name'     => 'email',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => array(
                array(
                    'name' => 'NotEmpty',
                    'options' => array(
                        'messages' => array(
                            'isEmpty' => 'Vui lòng nhập thông tin'
                        )
                    )
                ),
            ),
        ]);
        
        $inputFilter->add([
            'name'     => 'agency_followup',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        /*
        $inputFilter->add([
            'name'     => 'partner_username',
            'required' => false,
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
                [
                    'name'    => 'StringLength',
                    'options' => [
                        'min' => 6,
                        'max' => 24,
                        'messages' => [
                            'stringLengthTooShort' => 'Tên đăng nhập từ 6 đến 24 ký tự.',
                            'stringLengthTooLong' => 'Tên đăng nhập từ 6 đến 24 ký tự.',
                        ]
                    ],
                ],
                [
                    'name' => CardPartnerExistsValidator::class,
                    'options' => [
                        'table' => $this->table,
                        'infoData' => $this->infoData
                    ],
                ],
            ],
        ]);
        */
        
        /*
        $inputFilter->add([
            'name'     => 'partner_pass',
            'required' => true,
            'filters'  => [],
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
                            'regexNotMatch' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa 1, chữ thường và 1 số'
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
        */
        
        /*
        $inputFilter->add([
            'name'                => 'confirm_password',
            'required'            => true,
            'error_message'       => 'Xác nhận mật khẩu không đúng',
            'filters'  => [],
            'validators' => [
                [
                    'name'    => 'Identical',
                    'options' => [
                        'token' => 'partner_pass',
                    ],
                ],
            ],
        ]);
        */
        
        
        //---------------- More Information
        
        $inputFilter->add([
            'name'     => 'representative_man',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'business_areas_id',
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
                            'notGreaterThan'  => 'Vui lòng chọn lĩnh vực kinh doanh',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'partner_scale',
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
                            'notGreaterThan'  => 'Vui lòng nhập qui mô doanh nghiệp',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contact_name',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contact_phone',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contact_email',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contact_mail',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'bank_account',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        //------------------- Oracle
        
        $inputFilter->add([
            'name'     => 'orc_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'orc_po_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'orc_business_unit',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'orc_sale_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
        
        //------------------- CMS
        
        $inputFilter->add([
            'name'     => 'cms_customer_code',
            'required' => false,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
        ]);
        
    }
    
    protected function addInputFile($sName, $bolRequired = false)
    {
        $fileInput = new FileInput($sName);
        $fileInput->setRequired($bolRequired);
        
        
        $fileInput->getValidatorChain()
            ->attachByName('filesize',      ['max' => '10Mb'])
            ->attachByName('filemimetype',  ['mimeType' => 'application/pdf,image/png']);
            //->attachByName('fileimagesize', ['maxWidth' => 1800, 'maxHeight' => 1800])
        
        $fileInput->getFilterChain()->attachByName('filerenameupload',
            [
                'target'    => './data/tmpuploads',
                'randomize' => true,
            ]
        );
        
        return $fileInput;
    }
}

