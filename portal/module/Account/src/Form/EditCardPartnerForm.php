<?php

namespace Account\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;

class EditCardPartnerForm extends Form
{

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		// Define form name
		parent::__construct('frmPartnerStaff');

		$this->setAttributes(array(
			'method' => 'post',
			'class' => 'form-horizontal user',
		));

		$this->addElements();
		$this->addInputFilter();
	}

	protected function addElements()
	{
		$this->add([
			'type'  => 'text',
			'name' => 'contact_name',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'contact_phone',
			'attributes' => [
				'class' => 'form-control',
				// 'readonly' => TRUE,

			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'contact_mail',
			'attributes' => [
				'class' => 'form-control',
			],
		]);

		$this->add([
			'type'  => 'text',
			'name' => 'contact_email',
			'attributes' => [
				'class' => 'form-control',
			],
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
		    'type'  => 'text',
		    'name' => 'bank_account',
		    'attributes' => [
		        'class' => 'form-control',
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
		    'name'     => 'bank_account',
		    'required' => false,
		    'filters'  => [
		        ['name' => 'StringTrim'],
		        ['name' => 'StripTags'],
		    ],
		]);
	}
}
