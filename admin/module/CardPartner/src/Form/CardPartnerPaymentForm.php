<?php

namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class CardPartnerPaymentForm extends Form
{

	public function __construct()
	{
		// Define form name
		parent::__construct('frmCardPartnerPayment');

		$this->setAttributes(array(
			'method' => 'post',
			'class' => 'form-horizontal',
		));
		$this->addElements();
		$this->addInputFilter();
	}

	protected function addElements()
	{

		$this->add([
			'type'  => 'Select',
			'name' => 'card_partner_id',
			'attributes' => [
				'id' => 'select_card_partner_id',
				'class' => 'form-control'
			],
			'options' => [
				'empty_option' => '--- Chọn ---',
				'disable_inarray_validator' => true,
			]
		]);
		
		$this->add([
		    'type' => 'File',
		    'name' => 'attached_file',
		    'attributes' => [
		        'class' => 'custom-file-input',
		    ],
		]);

		$this->add([
			'type'  => 'Text',
			'name' => 'amount',
			'attributes' => [
				'class' => 'form-control number-format',
				'placeholder' => 0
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

	public function addInputFilter()
	{
		$inputFilter = new InputFilter();
		$this->setInputFilter($inputFilter);
		

		$inputFilter->add([
			'name'     => 'card_partner_id',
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
                            'notGreaterThan'  => 'Vui lòng chọn khách hàng',
                        ]
                    ],
                ],
            ],
		]);

		$inputFilter->add([
			'name'     => 'amount',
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
			'validators' => [
			    [
			        'name'    => 'GreaterThan',
			        'options' => [
			            'min' => 1000,
			            'messages' => [
			                'notGreaterThan'  => 'Số tiền thanh toán không hợp lệ',
			            ]
			        ],
			    ],
			]
		]);
	}
	
	public function addUploadFilter()
	{
	    $inputFilter = new InputFilter();
	    $this->setInputFilter($inputFilter);
	    
	    $inputFilter->add([
	        'name'     => 'card_partner_id',
	        'required' => false,
	    ]);
	    
	    $fileInput = $this->addInputFile('attached_file', true);
	    $inputFilter->add($fileInput);
	}
	
	protected function addInputFile($sName, $bolRequired = false)
	{
	    $fileInput = new FileInput($sName);
	    $fileInput->setRequired($bolRequired);
	    
	    
	    $fileInput->getValidatorChain()
	    ->attachByName('filesize',      ['max' => '10Mb'])
	    ->attachByName('filemimetype',  ['mimeType' => 'application/csv, application/vnd.ms-excel']);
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
