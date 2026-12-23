<?php
namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Card\Model\CardBatchStatusTable;
use CardPartner\Model\CardPartnerStatusTable;
use Voucher\Model\VoucherCampaignStatusTable;
use Card\Model\CardStatusTable;
use CardPartner\Model\ContractStatusTable;

class StatusOptionPlugin extends AbstractPlugin
{
    private $cardStatusTable;
    private $cardBatchStatusTable;
    private $cardPartnerStatusTable;
    private $voucherCampaignStatusTable;
    private $cpContractStatusTable;
    
    public function __construct(
        CardStatusTable $cardStatusTable,
        CardBatchStatusTable $cardBatchStatusTable, 
        CardPartnerStatusTable $cardPartnerStatusTable, 
        VoucherCampaignStatusTable $voucherCampaignStatusTable,
        ContractStatusTable $cpContractStatusTable)
    {
        $this->cardStatusTable              = $cardStatusTable;
        $this->cardBatchStatusTable         = $cardBatchStatusTable;
        $this->cardPartnerStatusTable       = $cardPartnerStatusTable;
        $this->voucherCampaignStatusTable   = $voucherCampaignStatusTable;
        $this->cpContractStatusTable        = $cpContractStatusTable;
    }
    
    public function optionCardStatus($aFilter = null)
    {
        $aResult = [];
        $aData = $this->cardStatusTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->value] = $item->name;
        }
        
        return $aResult;
    }
    
    public function optionCardUnblock($aFilter = null)
    {
        return array(
            '0' => 'Đang khóa',
            '1' => 'Đang mở',
            '2' => 'Closed',
            '3' => 'Expired',
        );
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
    
    public function optionCPContractStatus($aFilter = null)
    {
        $aResult = [];
        $aData = $this->cpContractStatusTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->value] = $item->name;
        }
        
        return $aResult;
    }
    
}

