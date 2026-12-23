<?php
namespace Account\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Account\Model\RoleTable;

class AccountOptionPlugin extends AbstractPlugin
{
    private $roleTable;
    
    public function __construct(RoleTable $roleTable)
    {
        $this->roleTable = $roleTable;
    }
    
    public function optionRole($aFilter)
    {
        $aResult = [];
        $aData = $this->roleTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
    
    public function optionAllRole($aFilter)
    {
        $aResult = [];
        $aData = $this->roleTable->getOptionAll($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
}

