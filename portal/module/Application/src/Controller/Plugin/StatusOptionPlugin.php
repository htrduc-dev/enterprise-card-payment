<?php
namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Card\Model\CardBatchStatusTable;
use CardPartner\Model\CardPartnerStatusTable;
use Voucher\Model\VoucherCampaignStatusTable;

class StatusOptionPlugin extends AbstractPlugin
{
    private $cardBatchStatusTable;
    private $cardPartnerStatusTable;
    private $voucherCampaignStatusTable;
    
    public function __construct(
        CardBatchStatusTable $cardBatchStatusTable, 
        CardPartnerStatusTable $cardPartnerStatusTable, 
        VoucherCampaignStatusTable $voucherCampaignStatusTable)
    {
        $this->cardBatchStatusTable = $cardBatchStatusTable;
        $this->cardPartnerStatusTable = $cardPartnerStatusTable;
        $this->voucherCampaignStatusTable = $voucherCampaignStatusTable;
    }
    
    public function optionCardBatchStatus($aFilter = null)
    {
        $aResult = [];
        $aData = $this->cardBatchStatusTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->value] = $item->name;
        }
        
        return $aResult;
    }
    
    public function optionCardPartnerStatus($aFilter = null)
    {
        $aResult = [];
        $aData = $this->cardPartnerStatusTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->value] = $item->name;
        }
        
        return $aResult;
    }
    
    public function optionVoucherCampaignStatus($aFilter = null)
    {
        $aResult = [];
        $aData = $this->voucherCampaignStatusTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->value] = $item->name;
        }
        
        return $aResult;
    }
}

