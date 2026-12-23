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

    public function optionCardBatchFull($aFilter)
    {
        $aResult = [];
        $aData = $this->cardBatchTable->getOptionFull($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        return $aResult;
    }
}
