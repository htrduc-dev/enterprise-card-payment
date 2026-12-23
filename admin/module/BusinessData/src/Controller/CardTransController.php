<?php

namespace BusinessData\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use BusinessData\Model\CardPayTransBusDat;
use Laminas\View\Model\ViewModel;
use BusinessData\Export\CardTransExport;
use Application\MyLib\FormatDateMyLib;

class CardTransController extends AbstractActionController
{
    private $cardPayTransBusDat;

    public function __construct(CardPayTransBusDat $cardPayTransBusDat)
    {
        $this->cardPayTransBusDat = $cardPayTransBusDat;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'             => $this->params()->fromQuery('card_number'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
            'method'                => 'one',
        );

        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffMonth($aFilter['from-date'], $aFilter['to-date']);

        $optionProvince         = $this->CommonOption()->optionProvince();
        if ($aFilter['act'] == 2) {
            $aResult = $this->cardPayTransBusDat->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
            );

            $oCardTransExport = new CardTransExport();
            $oCardTransExport->one($aResult, $aOption);
            exit();
        }


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTransBusDat->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $iTotalAmount = 0;

        return new ViewModel([
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'aFilter'               => $aFilter,
            'optionProvince'        => $optionProvince,
            'iTotalAmount'          => $iTotalAmount,
        ]);
    }

    public function twoAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number', ''),
            'driver_province_id'    => (int)$this->params()->fromQuery('driver_province_id', 0),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
            'method'                => 'two',
        );

        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffMonth($aFilter['from-date'], $aFilter['to-date']);

        $optionProvince         = $this->CommonOption()->optionProvince();
        if ($aFilter['act'] == 2) {
            $aResult = $this->cardPayTransBusDat->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince
            );

            $oCardTransExport = new CardTransExport();
            $oCardTransExport->two($aResult, $aOption);
            exit();
        }


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTransBusDat->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $iTotalAmount = 0;

        return new ViewModel([
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'aFilter'               => $aFilter,
            'optionProvince'        => $optionProvince,
            'iTotalAmount'          => $iTotalAmount,
        ]);
    }

    public function threeAction()
    {
        $infoAccount = $this->CurrentAccount();

        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number', ''),
            'card_province_id'      => (int)$this->params()->fromQuery('card_province_id', 0),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
            'method'                => 'three',
        );


        $oFormatDateMyLib   = new FormatDateMyLib();
        $aFilter['limit_range_date'] = $oFormatDateMyLib->diffMonth($aFilter['from-date'], $aFilter['to-date']);

        $optionProvince         = $this->CommonOption()->optionProvince();
        if ($aFilter['act'] == 2) {
            $aResult = $this->cardPayTransBusDat->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince
            );

            $oCardTransExport = new CardTransExport();
            $oCardTransExport->three($aResult, $aOption);
            exit();
        }


        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayTransBusDat->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $iTotalAmount = 0;

        return new ViewModel([
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'aFilter'               => $aFilter,
            'optionProvince'        => $optionProvince,
            'iTotalAmount'          => $iTotalAmount,
        ]);
    }
}