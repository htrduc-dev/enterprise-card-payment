<?php
namespace Voucher\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Voucher\Model\VoucherCampaignTable;

class VoucherOptionPlugin extends AbstractPlugin
{
    private $voucherCampaignTable;
    
    public function __construct(VoucherCampaignTable $voucherCampaignTable)
    {
        $this->voucherCampaignTable = $voucherCampaignTable;
    }
    
    public function optionVoucherCampaign($aFilter)
    {
        $aResult = [];
        $aData = $this->voucherCampaignTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
    
    public function optionUsed()
    {
        return array(
            '0' => 'Chưa sử dụng',
            '1' => 'Đã sử dụng',
        );
    }
    
    public function optionStatusVoucher()
    {
        return array(
            '0' => 'Inactive',
            '1' => 'Active',
        );
    }
}

