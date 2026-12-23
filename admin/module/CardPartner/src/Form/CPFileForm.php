<?php
namespace CardPartner\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class CPFileForm extends Form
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
            'name' => 'title',
            'attributes' => [
                'class' => 'form-control',
                'placeholder' => 'Tiêu đề'
            ],
        ]);
        
        $this->add([
            'type' => 'File',
            'name' => 'cp_file',
            'attributes' => [
                'class' => 'custom-file-input',
            ],
        ]);
        
        $this->add([
            'type' => 'Hidden',
            'name' => 'card_partner_id',            
        ]);
        
        $this->add([
            'type' => 'Hidden',
            'name' => 'contract_id',
        ]);
        
        $this->add(new Element\Csrf('csrf'));
    }
    
    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        
        $inputFilter->add([
            'name'     => 'title',
            'required' => true,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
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
        
        $fileInput = $this->addInputFile('cp_file', true);
        $inputFilter->add($fileInput);
        
        $inputFilter->add([
            'name'     => 'card_partner_id',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'contract_id',
            'required' => true,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
    }
    
    protected function addInputFile($sName, $bolRequired = false)
    {
        $fileInput = new FileInput($sName);
        $fileInput->setRequired($bolRequired);
        
        
        $fileInput->getValidatorChain()
            ->attachByName('filesize',      ['max' => '5Mb'])
            ->attachByName('fileExtension', ['extension' => 'jpg, jpeg, png, gif, pdf, doc, docx'])
            ->attachByName('filemimetype',  ['mimeType' => 'image/png,image/x-png,image/jpeg,image/gif,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
        //->attachByName('fileimagesize', ['maxWidth' => 1800, 'maxHeight' => 1800])
        
        $fileInput->getFilterChain()->attachByName('filerenameupload', [
            'target'                => './data/tmpuploads/cp',
            //'overwrite'     => true,
            'randomize'             => true,
            'useUploadExtension'    => true,
        ]);
        
        return $fileInput;
    }
}

