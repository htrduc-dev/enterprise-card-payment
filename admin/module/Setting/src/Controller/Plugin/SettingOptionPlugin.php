<?php
namespace Setting\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Setting\Model\DiscountTable;
use Setting\Model\MerchantTable;

class SettingOptionPlugin extends AbstractPlugin
{
    private $discountTable;
    private $merchantTable;
    
    public function __construct(DiscountTable $discountTable, MerchantTable $merchantTable)
    {
        $this->discountTable = $discountTable;
        $this->merchantTable = $merchantTable;
    }
    
    public function optionDiscount($aFilter)
    {
        $aResult = [];
        $aData = $this->discountTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
    
    public function optionMerchant($aFilter)
    {
        $aResult = [];
        $aData = $this->merchantTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
}

