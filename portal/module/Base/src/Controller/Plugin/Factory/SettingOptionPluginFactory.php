<?php
namespace Base\Controller\Plugin\Factory;

use Base\Model\DiscountPrepaidClientTable;
use Interop\Container\ContainerInterface;
use Base\Model\DiscountTable;
use Base\Controller\Plugin\SettingOptionPlugin;

class SettingOptionPluginFactory
{
    public function __invoke(ContainerInterface $container)
    {
        $discountTable = $container->get(DiscountTable::class);
        $discountPrepaidClientTable = $container->get(DiscountPrepaidClientTable::class);
        
        return new SettingOptionPlugin($discountTable, $discountPrepaidClientTable);
    }
}

