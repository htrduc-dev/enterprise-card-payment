<?php

namespace TransportMana\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use TransportMana\Model\TaxiTable;
use Laminas\View\Model\ViewModel;

class TaxiController extends AbstractActionController
{
    private $taxiTable;

    public function __construct(TaxiTable $taxiTable)
    {
        $this->taxiTable = $taxiTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'taxi_code'           => $this->params()->fromQuery('taxi_code'),
            'taxi_serial'         => $this->params()->fromQuery('taxi_serial'),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->taxiTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
        ]);
    }
}