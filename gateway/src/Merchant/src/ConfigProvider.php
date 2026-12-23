<?php
namespace Merchant;

class ConfigProvider
{
    public function __invoke() : array
    {
        return [
            'dependencies' => $this->getDependencies(),
        ];
    }
    
    public function getDependencies() : array
    {
        return [
            'invokables' => [
                
            ],
            'factories'  => [
                Handler\HoldVoucherHandler::class => Handler\Factory\HoldVoucherHandlerFactory::class,
                
                Model\MerchantTable::class => Model\Factory\MerchantTableFactory::class,
                Model\MerVoucherCampaignTable::class => Model\Factory\MerVoucherCampaignTableFactory::class,
                Model\MerVoucherTable::class => Model\Factory\MerVoucherTableFactory::class,
            ],
        ];
    }
}

