<?php

namespace Base\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;
use Base\Validator\PartnerStaffExistsValidator;

class AddPartnerStaffForm extends Form
{
	private $partnerStaffTable = null;
	private $aFilterOption = null;

	/**
	 * Constructor.
	 */
	public function __construct($partnerStaffTable = null, $aFilterOption = null)
	{
		// Define form name
		parent::__construct('frmPartnerStaff');

		$this->setAttributes(array(
			'method' => 'post',
			'class' => 'form-horizontal user',
		));

		$this->partnerStaffTable = $partnerStaffTable;
		$this->aFilterOption = $aFilterOption;

		$this->addElements();
		$this->addInputFilter();
	}

	protected function addElements()
	{
		$this->add([
			'type'  => 'text',
			'name' => 'name',
			'attributes' => [
				'class' => 'form-control',
				'style' => 'text-transform: uppercase',

			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'mobile',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'email',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'Select',
			'name' => 'department_id',
			'attributes' => [
				'class' => 'form-control'
			],
		]);

		$this->add([
			'type'  => 'Select',
			'name' => 'chuc_danh',
			'attributes' => [
				'class' => 'form-control'
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'han_muc_thang',
			'attributes' => [
				'class' => 'form-control inputmask',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'han_muc_ngay',
			'attributes' => [
				'class' => 'form-control inputmask',
			],
		]);
		
		$this->add([
		    'type'  => 'Textarea',
		    'name' => 'note',
		    'attributes' => [
		        'class' => 'form-control',
		        'rows' => '2'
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

	private function addInputFilter()
	{
		$inputFilter = new InputFilter();
		$this->setInputFilter($inputFilter);

		$inputFilter->add([
			'name'     => 'name',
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
				]
			],
		]);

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
					'name' => PartnerStaffExistsValidator::class,
					'options' => [
						'table' => $this->partnerStaffTable,
						'infoData' => $this->aFilterOption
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

		$inputFilter->add([
			'name'     => 'email',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				['name' => 'StripTags'],
			],

		]);

		$inputFilter->add([
			'name'     => 'department_id',
			'required' => true,
			'filters'  => [
				['name' => 'ToInt'],
			],
		]);

		$inputFilter->add([
			'name'     => 'chuc_danh',
			'required' => true,
			'filters'  => [
				['name' => 'ToInt'],
			],
		]);

		$inputFilter->add([
			'name'     => 'han_muc_thang',
			'required' => true,
			'filters'  => [
				['name' => 'StringTrim'],
				['name' => 'StripTags'],
				[
					'name' => 'NumberFormat',
					'options' => array(
						'locale' => 'en_US',
					),
				],
			],
			'validators' => [

				// [
				// 	'name'    => 'Digits',
				// 	'options' => [
				// 		'messages' => [
				// 			'notDigits'  => 'Chỉ chứa các ký tự số',
				// 		]
				// 	]
				// ],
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
						'pattern' => '/^(?:-?\d+)?$/',
						'messages' => [
							'regexNotMatch' => 'Thông tin nhập không hợp lệ'
						]
					]
				],
				[
					'name'    => 'GreaterThan',
					'options' => [
						'min' => -1,
						'messages' => [
							'notGreaterThan'  => 'Vui lòng nhập số không âm',
						]
					],
				],
			],
		]);

		$inputFilter->add([
			'name'     => 'han_muc_ngay',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				['name' => 'StripTags'],
				[
					'name' => 'NumberFormat',
					'options' => array(
						'locale' => 'en_US',
					),
				],
			],
			'validators' => [
				// [
				// 	'name'    => 'Digits',
				// 	'options' => [
				// 		'messages' => [
				// 			'notDigits'  => 'Chỉ chứa các ký tự số',
				// 		]
				// 	]
				// ],
				[
					'name' => 'Regex',
					'options' => [
						'pattern' => '/^(?:-?\d+)?$/',
						'messages' => [
							'regexNotMatch' => 'Thông tin nhập không hợp lệ'
						]
					]
				],
				[
					'name'    => 'GreaterThan',
					'options' => [
						'min' => -1,
						'messages' => [
							'notGreaterThan'  => 'Vui lòng nhập số không âm',
						]
					],
				],
			],
		]);
		
		$inputFilter->add([
		    'name'     => 'note',
		    'required' => false,
		    'filters'  => [
		        ['name' => 'StringTrim'],
		        ['name' => 'StripTags'], 
		    ],		    
		]);
	}
}
