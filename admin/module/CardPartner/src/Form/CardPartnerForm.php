<?php

namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;
use CardPartner\Validator\CardPartnerExistsValidator;

class CardPartnerForm extends Form
{
	/**
	 * Scenario ('create' or 'update').
	 * @var string
	 */
	private $scenario;
	private $cardPartnerTable = null;
	private $oCardPartner = null;

	/**
	 * Constructor.
	 */
	public function __construct($scenario = 'create', $cardPartnerTable = null, $oCardPartner = null)
	{
		// Define form name
		parent::__construct('frmCardPartner');

		$this->setAttributes(array(
			'method' => 'post',
			'class' => 'form-horizontal',
		));

		// Save parameters for internal use.
		$this->scenario = $scenario;
		$this->cardPartnerTable = $cardPartnerTable;
		$this->oCardPartner = $oCardPartner;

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
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'address',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'tel',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'customer_code',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'Text',
			'name' => 'partner_limit',
			'attributes' => [
				'class' => 'form-control number-format',
				'placeholder' => 0
			],
		]);

		$this->add([
			'type'  => 'Text',
			'name' => 'balance',
			'attributes' => [
				'class' => 'form-control number-format',
				'placeholder' => 0
			],
		]);

		$this->add([
			'type'  => 'Select',
			'name' => 'personal_type',
			'attributes' => [
				'class' => 'form-control'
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

		$this->add([
			'type' => 'text',
			'name' => 'date_sign',
			'attributes' => [
				'class' => 'form-control',
				'id' => 'date_sign',
				'placeholder' => 'dd-mm-yyyy',
			],
		]);

		$this->add([
			'type' => 'text',
			'name' => 'date_expire',
			'attributes' => [
				'class' => 'form-control',
				'id' => 'date_expire',
				'placeholder' => 'dd-mm-yyyy',
			],
		]);

		$this->add([
			'type' => 'text',
			'name' => 'date_kyquy',
			'attributes' => [
				'class' => 'form-control',
				'id' => 'date_kyquy',
				'placeholder' => 'dd-mm-yyyy',
			],
		]);

		$this->add([
			'type' => 'text',
			'name' => 'date_pay_kyquy',
			'attributes' => [
				'class' => 'form-control',
				'id' => 'date_pay_kyquy',
				'placeholder' => 'dd-mm-yyyy',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'pay_doccument',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		if ($this->scenario == 'create') {
			$this->add([
				'type'  => 'text',
				'name' => 'partner_username',
				'attributes' => [
					'class' => 'form-control',
				],
			]);

			$this->add([
				'type'  => 'password',
				'name' => 'partner_pass',
				'attributes' => [
					'class' => 'form-control',
				],
			]);

			$this->add([
				'type'  => 'password',
				'name' => 'confirm_password',
				'attributes' => [
					'class' => 'form-control',
				],
			]);
		}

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
			'name'     => 'customer_code',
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
			'name'     => 'partner_limit',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				[
					'name' => 'NumberFormat',
					'options' => array(
						'locale' => 'en_US',
					),
				],
			    ['name' => 'ToInt'],
			],
		]);

		$inputFilter->add([
			'name'     => 'balance',
		    'required' => false,
			'filters'  => [
				[
					'name' => 'NumberFormat',
					'options' => array(
						'locale' => 'en_US',
					),
				],
			    ['name' => 'ToInt'],
			],
		]);

		$inputFilter->add([
			'name'     => 'personal_type',
			'required' => true,
			'filters'  => [
				['name' => 'ToInt'],
			],
		]);

		$inputFilter->add([
			'name'     => 'agency_followup',
			'required' => false,
			'filters'  => [
				['name' => 'ToInt'],
			],
		]);

		$inputFilter->add([
			'name'     => 'date_sign',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				[
					'name' => 'DatetimeFormatter',
					'options' => [
						'format' => 'Y-m-d',
					]
				],
			],
		]);

		$inputFilter->add([
			'name'     => 'date_expire',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				[
					'name' => 'DatetimeFormatter',
					'options' => [
						'format' => 'Y-m-d',
					]
				],
			],
		]);

		$inputFilter->add([
			'name'     => 'date_kyquy',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				[
					'name' => 'DatetimeFormatter',
					'options' => [
						'format' => 'Y-m-d',
					]
				],
			],
		]);

		$inputFilter->add([
			'name'     => 'date_pay_kyquy',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				[
					'name' => 'DatetimeFormatter',
					'options' => [
						'format' => 'Y-m-d',
					]
				],
			],
		]);

		$inputFilter->add([
			'name'     => 'pay_doccument',
			'required' => false,
			'filters'  => [
				['name' => 'StringTrim'],
				['name' => 'StripTags'],
			],
		]);

		if ($this->scenario == 'create') {
			$inputFilter->add([
				'name'     => 'partner_username',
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
							'cardPartnerTable' => $this->cardPartnerTable,
							'oCardPartner' => $this->oCardPartner
						],
					],
				],
			]);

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
		}
	}
}
