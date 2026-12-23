<?php
namespace Setting\Controller\Plugin\Factory;

use Interop\Container\ContainerInterface;
use Setting\Model\DiscountTable;
use Setting\Controller\Plugin\SettingOptionPlugin;
use Setting\Model\MerchantTable;

class SettingOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $discountTable = $container->get(DiscountTable::class);
        $merchantTable = $container->get(MerchantTable::class);
        
        return new SettingOptionPlugin($discountTable, $merchantTable);
    }
}

