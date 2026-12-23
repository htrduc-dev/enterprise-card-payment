<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOVoucherTable;
use HeadOffice\Model\HOVoucherCampaignTable;

class VoucherCampaignController extends AbstractActionController
{
    private $hoVoucherTable;
    private $hoVoucherCampaignTable;

    public function __construct(HOVoucherTable $hoVoucherTable, HOVoucherCampaignTable $hoVoucherCampaignTable)
    {
        $this->hoVoucherTable             = $hoVoucherTable;
        $this->hoVoucherCampaignTable     = $hoVoucherCampaignTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'       => $this->params()->fromQuery('province_id', 0),
            'name'              => $this->params()->fromQuery('name'),
            'status'            => $this->params()->fromQuery('status', -1),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->hoVoucherCampaignTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionProvince = $this->CommonOption()->optionProvince();
        $optionStatus = $this->StatusOption()->optionVoucherCampaignStatus();

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionStatus'          => $optionStatus,
            'optionProvince'        => $optionProvince,
        ]);
    }


    public function confirmExpertiseAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData      = $this->params()->fromPost();
            $sTokenData     = !empty($aPostData['token_data']) ? trim($aPostData['token_data']) : '';
            $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
            $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
            if (!$bolPermission) {
                echo -1;
                exit();
            }

            $id             = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iStatus        = isset($aPostData['status']) ? (int)$aPostData['status'] : 0;
            $sAct           = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'voucher_campaign_id'   => $id,
                );

                $infoData = $this->hoVoucherCampaignTable->getDataV4($aFilter);
                if (!isset($infoData['id'])) {
                    echo -1;
                    exit();
                }

                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoData'          => $infoData,
                    'sTokenData'        => $sTokenData,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            } elseif ($sAct == 'update') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'voucher_campaign_id'   => $id,
                );

                $infoData = $this->hoVoucherCampaignTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 3) {

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'campaign_id'           => $id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => $iStatus,
                    );
                    $iLogId = $this->hoVoucherCampaignTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->hoVoucherCampaignTable->updateStatus($aDataUpdate);
                    }
                }
            }

            echo $id;
            exit();
        }
    }
}