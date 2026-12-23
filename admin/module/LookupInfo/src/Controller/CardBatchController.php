<?php
namespace LookupInfo\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Card\Model\CardBatchTable;

class CardBatchController extends AbstractActionController
{
    private $cardBatchTable;
    
    public function __construct(CardBatchTable $cardBatchTable)
    {
        $this->cardBatchTable = $cardBatchTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        if ( !empty($aFilter['card_number']) ) {
            $oPaginator = $this->cardInfoTable->lookupInfo($infoAccount, $aFilter);
            $oPaginator->setCurrentPageNumber($iPage);
            $oPaginator->setItemCountPerPage($iLimit);
        }
        else {
            $oPaginator = [];
        }
        
        $optionProvince = $this->CommonOption()->optionProvince();
        
        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionProvince'    => $optionProvince,
            'cardManager'       => $this->cardManager,
        ]);
    }
}

