<?php

namespace Base\Form;

use Laminas\Form\Form;
use Laminas\Form\Element;
use Laminas\InputFilter\InputFilter;
use Laminas\InputFilter\FileInput;

class ImportPartnerStaffForm extends Form
{
    // private $sPathFile =  './public/upload/import-file/';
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
            'name' => 'staff_list',
            'attributes' => [
            ],
        ]);

        $this->add(new Element\Csrf('csrf'));
    }

    protected function addInputFilter()
    {
        $inputFilter = new InputFilter();
        $this->setInputFilter($inputFilter);
        $fileInput = $this->addInputFile('staff_list', true);
        $inputFilter->add($fileInput);
    }

    protected function addInputFile($sName, $bolRequired = false)
    {
        $fileInput = new FileInput($sName);
        $fileInput->setRequired($bolRequired);


        $fileInput->getValidatorChain()
            ->attachByName('filesize',      ['max' => '10Mb'])
            ->attachByName('fileExtension', ['extension' => 'xls, xlsx'])
            ->attachByName('filemimetype',  ['mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        $fileInput->getFilterChain()->attachByName('filerenameupload', [
            'target'                => './public/import/import-file',
            'overwrite'             => true,
            'randomize'             => true,
            'useUploadExtension'    => true,
        ]);

        return $fileInput;
    }
}
