<?php

namespace LookupInfo\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Voucher\Model\VoucherTable;
use LookupInfo\Model\VoucherTransLookup;
use LookupInfo\Export\VoucherExport;

class VoucherController extends AbstractActionController
{
    private $voucherTable;
    private $voucherTransLookup;

    public function __construct(VoucherTable $voucherTable, VoucherTransLookup $voucherTransLookup)
    {
        $this->voucherTable             = $voucherTable;
        $this->voucherTransLookup       = $voucherTransLookup;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherTable->lookupInfo($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionProvince = $this->CommonOption()->optionProvince();

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionProvince'        => $optionProvince,
        ]);
    }

    public function transAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'trans_id'              => $this->params()->fromQuery('trans_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'driver_phone'          => $this->params()->fromQuery('driver_phone'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );

        $optionProvince = $this->CommonOption()->optionProvince();

        if ($aFilter['act'] == 2) {

            $aResult = $this->voucherTransLookup->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
            );

            $oVoucherExport = new VoucherExport();
            $oVoucherExport->trans($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherTransLookup->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);


        $iTotalAmount = 0;
        return new ViewModel([
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'aFilter'                   => $aFilter,
            'iTotalAmount'              => $iTotalAmount,
            'optionProvince'            => $optionProvince,
        ]);
    }
}