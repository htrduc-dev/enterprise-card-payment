<?php
namespace Card\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Card\Model\CardBatchTable;

class CardOptionPlugin extends AbstractPlugin
{
    private $cardBatchTable;
    
    public function __construct(CardBatchTable $cardBatchTable)
    {
        $this->cardBatchTable = $cardBatchTable;
    }
    
    public function optionCardBatch($aFilter)
    {
        $aResult = [];
        $aData = $this->cardBatchTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
    
    public function optionSource()
    {
        return array(
            '0' => 'Admin',
            '1' => 'Portal',
            '2' => 'File',
        );
    }
    
    public function optionCardClass()
    {
        return array(
            '0' => 'Thẻ vật lý',
            '1' => 'Thẻ số',
        );
    }
    
    public function optionTransType()
    {
        return array(
            '1' => 'Tự động',
            '2' => 'Nhập PIN',
            '3' => 'QR Scan',
        );
    }

    public function optionCardGift()
    {
        return array(
            '0' => 'Thẻ thường',
            '1' => 'Thẻ quà tặng',
        );
    }
}

