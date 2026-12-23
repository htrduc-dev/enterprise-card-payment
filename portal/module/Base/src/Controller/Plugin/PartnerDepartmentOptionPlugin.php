<?php

namespace Base\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;

use Base\Model\PartnerDepartmentTable;

class PartnerDepartmentOptionPlugin extends AbstractPlugin
{
    private $departmentTable;

    public function __construct(PartnerDepartmentTable $departmentTable)
    {
        $this->departmentTable = $departmentTable;
    }

    public function optionPartnerDepartment($aFilter)
    {
        $aResult = [];

        $aData = $this->departmentTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }

        return $aResult;
    }

    public function optionPartnerDepartmentFull($aFilter)
    {
        $aResult = [];

        $aData = $this->departmentTable->getOptionFull($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }

        return $aResult;
    }
}
