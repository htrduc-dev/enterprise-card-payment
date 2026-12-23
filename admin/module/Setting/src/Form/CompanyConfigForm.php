<?php
namespace Setting\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class CompanyConfigForm extends Form
{
    
    public function __construct()
    {
        parent::__construct();
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        $this->add([
            'type'  => 'Text',
            'name' => 'config_loyal_point',
            'attributes' => [                
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'config_card',
            'attributes' => [
                'class' => 'form-control number-format',
                'placeholder' => 0
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'send_sms',
            'attributes' => [
                'class' => 'form-control'
            ],
            'options' => [
                'value_options' => [
                    '0' => 'Không',
                    '1' => 'Có',
                ]
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'debt_statement_day',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'verify_statement_numday',
            'attributes' => [
                'class' => 'form-control',
            ],
            'options' => [
                'value_options' => [
                    '0' => '0',
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                    '5' => '5',
                ]
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'vat_tax_percent',
            'attributes' => [
                'class' => 'form-control',
                'readonly' => true
            ],
        ]);
        
        $this->add([
            'type' => 'File',
            'name' => 'card_postpaid_template',
            'attributes' => [
                'class' => 'custom-file-input',
            ],
        ]);
        
        $this->add([
            'type' => 'File',
            'name' => 'card_prepaid_template',
            'attributes' => [
                'class' => 'custom-file-input',
            ],
        ]);
        
        $this->add([
            'type' => 'File',
            'name' => 'voucher_template',
            'attributes' => [
                'class' => 'custom-file-input',
            ],
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'config_loyal_point',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'config_card',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'send_sms',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'debt_statement_day',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'verify_statement_numday',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'vat_tax_percent',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $fileInput = $this->addInputFile('card_postpaid_template');
        $inputFilter->add($fileInput);
        
        $fileInput = $this->addInputFile('card_prepaid_template');
        $inputFilter->add($fileInput);
        
        $fileInput = $this->addInputFile('voucher_template');
        $inputFilter->add($fileInput);
    }
    
    protected function addInputFile($sName, $bolRequired = false)
    {
        $fileInput = new FileInput($sName);
        $fileInput->setRequired($bolRequired);
        
        
        $fileInput->getValidatorChain()
            ->attachByName('filesize',      ['max' => '2Mb'])
            ->attachByName('fileExtension', ['extension' => 'png, jpeg, jpg, gif'])
            ->attachByName('filemimetype',  ['mimeType' => 'image/png,image/x-png,image/jpeg,image/gif']);
       
        
        $fileInput->getFilterChain()->attachByName('filerenameupload', [
            'target'    => './data/tmpuploads/img.jpg',
            'randomize' => true,
        ]);
        
        return $fileInput;
    }
}

