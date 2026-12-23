<?php
namespace Base\Controller\Plugin;

use Base\Model\DiscountPrepaidClientTable;
use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Base\Model\DiscountTable;

class SettingOptionPlugin extends AbstractPlugin
{
    private $discountTable;
    private $discountPrepaidClientTable;
    
    public function __construct(
        DiscountTable $discountTable,
        DiscountPrepaidClientTable $discountPrepaidClientTable
    )
    {
        $this->discountTable                    = $discountTable;
        $this->discountPrepaidClientTable       = $discountPrepaidClientTable;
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

    public function optionDiscountPrepaidClient($aFilter)
    {
        $aResult = [];

        $aFilter['type'] = 2;
        $aData = $this->discountPrepaidClientTable->getOption($aFilter);
        if ( count($aData) < 1 ) {
            $aFilter['type'] = 1;
            $aData = $this->discountPrepaidClientTable->getOption($aFilter);
        }

        foreach ($aData as $item) {
            $aResult[$item['discount_prepaid_id']] = $item['name'];
        }

        return $aResult;
    }
}

