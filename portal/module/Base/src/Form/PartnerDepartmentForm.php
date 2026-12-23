<?php

namespace Base\Form;

use Laminas\Form\Form;
use Laminas\InputFilter\InputFilter;
use Base\Validator\PartnerDepartmentExistsValidator;

class PartnerDepartmentForm extends Form
{
	private $partnerDepartmentTable = null;
	private $aFilterOption = null;

	/**
	 * Constructor.
	 */
	public function __construct($partnerDepartmentTable = null, $aFilterOption = null)
	{
		// Define form name
		parent::__construct('frmPartnerDepartment');

		$this->setAttributes(array(
			'method' => 'post',
			'class' => 'form-horizontal user',
		));

		$this->partnerDepartmentTable = $partnerDepartmentTable;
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
					'name' => PartnerDepartmentExistsValidator::class,
					'options' => [
						'table' => $this->partnerDepartmentTable,
						'infoData' => $this->aFilterOption
					],
				],
			],


		]);
	}
}
