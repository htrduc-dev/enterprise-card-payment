<?php

namespace LookupInfo\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use LookupInfo\Model\ClientCardTable;
use Laminas\View\Model\ViewModel;

class ClientCardController extends AbstractActionController
{
    private $clientCardTable;

    public function __construct(ClientCardTable $clientCardTable)
    {
        $this->clientCardTable = $clientCardTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'client_phone'          => $this->params()->fromQuery('client_phone'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'from-date'             => $this->params()->fromQuery('from-date', ''),
            'to-date'               => $this->params()->fromQuery('to-date', ''),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->clientCardTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
        ]);
    }
}