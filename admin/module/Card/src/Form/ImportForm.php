<?php
namespace Card\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class ImportForm extends Form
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
            'type'  => 'select',
            'name' => 'card_partner_id',
            'attributes' => [
                'id' => 'card_partner_id',
                'class' => 'form-control',
            ],
            'options' => [
                'disable_inarray_validator' => true,
                'empty_option' => '-- Chọn --',
            ]
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'title',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type' => 'File',
            'name' => 'attached_file',
            'attributes' => [
                'class' => 'custom-file-input',
            ],
        ]);
        
        $this->add([
            'type'      => 'Hidden',
            'name'      => 'act',
            'attributes' => [
                'value' => 'upload',
            ],
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        
        $inputFilter->add([
            'name'     => 'card_partner_id',
            'filters'  => [
                ['name' => 'ToInt'],
            ],
            'validators' => [
                [
                    'name'    => 'GreaterThan',
                    'options' => [
                        'min' => 0,
                        'messages' => [
                            'notGreaterThan'  => 'Vui lòng chọn đối tác',
                        ]
                    ],
                ],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'title',
            'required' => true,
            'filters'  => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],
            'validators' => [
                [
                    'name' => 'NotEmpty',
                    'options' => [
                        'messages' => ['isEmpty' => 'Vui lòng nhập thông tin']
                    ]
                ],
            ],
        ]);
        
        
        $fileInput = new FileInput('attached_file');
        $fileInput->setRequired(true);
        
        $fileInput->getValidatorChain()
            ->attachByName('filesize',      ['max' => '10Mb'])
            ->attachByName('fileExtension', ['extension' => 'xls, xlsx'])
            ->attachByName('filemimetype',  ['mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        
        $fileInput->getFilterChain()->attachByName('filerenameupload', [
            'target'                => './data/tmpuploads/cp',
            'randomize'             => true,
            'useUploadExtension'    => true,
        ]);
        
        $inputFilter->add($fileInput);
        
        $this->setInputFilter($inputFilter);
        
    }
}

