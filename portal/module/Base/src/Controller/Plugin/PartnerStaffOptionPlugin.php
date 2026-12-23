<?php

namespace Base\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;

use Base\Model\PartnerStaffTable;

class PartnerStaffOptionPlugin extends AbstractPlugin
{
    private $staffTable;

    public function __construct(PartnerStaffTable $staffTable)
    {
        $this->staffTable = $staffTable;
    }

    public function optionPartnerStaff($aFilter)
    {
        $aResult = [];

        $aData = $this->staffTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }

        return $aResult;
    }
}
