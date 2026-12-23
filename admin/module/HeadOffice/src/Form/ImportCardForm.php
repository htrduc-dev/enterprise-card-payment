<?php
namespace HeadOffice\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class ImportCardForm extends Form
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
        
        $fileInput = new FileInput('attached_file');
        $fileInput->setRequired(true);
        
        $fileInput->getValidatorChain()
            ->attachByName('filesize',      ['max' => '10Mb'])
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

