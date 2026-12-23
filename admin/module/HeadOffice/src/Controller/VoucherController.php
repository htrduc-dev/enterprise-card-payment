<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOVoucherTable;
use HeadOffice\Model\HOVoucherCampaignTable;
use HeadOffice\Model\HOVoucherTransTable;
use HeadOffice\Export\VoucherExport;

class VoucherController extends AbstractActionController
{
    private $hoVoucherTable;
    private $hoVoucherCampaignTable;
    private $hoVoucherTransTable;

    public function __construct(HOVoucherTable $hoVoucherTable, HOVoucherCampaignTable $hoVoucherCampaignTable, HOVoucherTransTable $hoVoucherTransTable)
    {
        $this->hoVoucherTable             = $hoVoucherTable;
        $this->hoVoucherCampaignTable     = $hoVoucherCampaignTable;
        $this->hoVoucherTransTable        = $hoVoucherTransTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'           => $this->params()->fromQuery('province_id', 0),
            'campaign_id'           => $this->params()->fromQuery('campaign_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'is_used'               => $this->params()->fromQuery('is_used', -1),
            'status'                => $this->params()->fromQuery('status', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );

        $optionUsed                 = $this->VoucherOption()->optionUsed();
        $optionStatusVoucher        = $this->VoucherOption()->optionStatusVoucher();

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->hoVoucherTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);


        $optionCampaign = array();
        if ((int)$aFilter['campaign_id'] > 0) {
            $infoCampaign = $this->hoVoucherCampaignTable->getData($aFilter['campaign_id']);
            if (isset($infoCampaign['id'])) {
                $optionCampaign = array(
                    $infoCampaign['id'] => $infoCampaign['name']
                );
            }
        }

        $optionProvince = $this->CommonOption()->optionProvince();

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionCampaign'            => $optionCampaign,
            'optionProvince'            => $optionProvince,
            'optionUsed'                => $optionUsed,
            'optionStatusVoucher'       => $optionStatusVoucher,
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
            'card_province_id'      => $this->params()->fromQuery('card_province_id'),
            'driver_province_id'    => $this->params()->fromQuery('driver_province_id'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );

        $optionProvince = $this->CommonOption()->optionProvince();

        if ($aFilter['act'] == 2) {

            $aResult = $this->hoVoucherTransTable->getList($infoAccount, $aFilter);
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

        $oPaginator = $this->hoVoucherTransTable->getList($infoAccount, $aFilter);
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