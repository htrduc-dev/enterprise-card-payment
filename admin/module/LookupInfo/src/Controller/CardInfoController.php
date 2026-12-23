<?php
namespace LookupInfo\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Card\Model\CardInfoTable;

use Laminas\View\Model\ViewModel;
use Card\Service\CardManager;

class CardInfoController extends AbstractActionController
{
    private $cardInfoTable;
    private $cardManager;
    
    public function __construct(CardInfoTable $cardInfoTable, CardManager $cardManager)
    {
        $this->cardInfoTable = $cardInfoTable;
        $this->cardManager = $cardManager;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_name'             => $this->params()->fromQuery('card_name'),
            'mobile'                => $this->params()->fromQuery('mobile'),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        if ( empty($aFilter['card_number']) && empty($aFilter['mobile']) && empty($aFilter['card_name']) ) {
            $oPaginator = [];
        }
        else {
            $oPaginator = $this->cardInfoTable->lookupInfo($infoAccount, $aFilter);
            $oPaginator->setCurrentPageNumber($iPage);
            $oPaginator->setItemCountPerPage($iLimit);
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

