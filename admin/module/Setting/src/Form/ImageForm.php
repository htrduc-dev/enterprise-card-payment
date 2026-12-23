<?php
namespace Setting\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class ImageForm extends Form
{
    private $scenario;
    
    public function __construct($scenario = 'create')
    {
        parent::__construct();
        
        $this->scenario     = $scenario;
        
        $this->addElements();
        $this->addInputFilter();
    }
    
    protected function addElements()
    {
        $this->add([
            'type'  => 'Select',
            'name' => 'type',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type' => 'File',
            'name' => 'picture',
            'attributes' => [
                'class' => 'custom-file-input',
            ],
        ]);
        
        $this->add([
            'type'  => 'Text',
            'name' => 'caption',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Number',
            'name' => 'ordering',
            'attributes' => [
                'class' => 'form-control',
            ],
        ]);
        
        $this->add([
            'type'  => 'Select',
            'name' => 'status',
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
            'name'     => 'type',
            'required' => true,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
            'validators' => [
               
            ],
        ]);
        
        if ( $this->scenario == 'create' ) {
            $fileInput = $this->addInputFile('picture', true);
        }
        else {
            $fileInput = $this->addInputFile('picture', false);
        }
        
        $inputFilter->add($fileInput);
        
        $inputFilter->add([
            'name'     => 'caption',
            'required' => false,
            'filters'  => [
                ['name' => 'StripTags'],
                ['name' => 'StringTrim'],
            ],
        ]);
        
        
        
        $inputFilter->add([
            'name'     => 'ordering',
            'required' => false,
            'filters'  => [
                ['name' => 'ToInt'],
            ],
        ]);
        
        $inputFilter->add([
            'name'     => 'status',
            'required' => false,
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
            ->attachByName('filesize',      ['max' => '2Mb'])
            ->attachByName('filemimetype',  ['mimeType' => 'image/png,image/x-png,image/jpeg,image/gif']);
            //->attachByName('fileimagesize', ['maxWidth' => 1800, 'maxHeight' => 1800])
        
        $fileInput->getFilterChain()->attachByName('filerenameupload', [
            'target'    => './data/tmpuploads/img.jpg',
            'randomize' => true,
        ]);
        
        return $fileInput;
    }
}

