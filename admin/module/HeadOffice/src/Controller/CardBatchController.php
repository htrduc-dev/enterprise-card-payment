<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOCardBatchTable;
use HeadOffice\Model\HOCardPartnerTable;
use HeadOffice\Model\HOCardInfoTable;

class CardBatchController extends AbstractActionController
{
    private $hoCardBatchTable;
    private $hoCardPartnerTable;
    private $hoCardInfoTable;

    public function __construct(HOCardBatchTable $hoCardBatchTable, HOCardPartnerTable $hoCardPartnerTable, HOCardInfoTable $hoCardInfoTable)
    {
        $this->hoCardBatchTable = $hoCardBatchTable;
        $this->hoCardPartnerTable = $hoCardPartnerTable;
        $this->hoCardInfoTable = $hoCardInfoTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'           => $this->params()->fromQuery('province_id', 0),
            'name'                  => $this->params()->fromQuery('name'),
            'code'                  => $this->params()->fromQuery('code'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'card_type'             => $this->params()->fromQuery('card_type', 0),
            'active_status'         => $this->params()->fromQuery('active_status', -1),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->hoCardBatchTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $infoCardPartner = $this->hoCardPartnerTable->getData($aFilter['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }

        $optionProvince = $this->CommonOption()->optionProvince();
        $optionStatus = $this->StatusOption()->optionCardBatchStatus();

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionStatus'              => $optionStatus,
            'optionCardType'            => $this->optionCardType(),
            'optionCardPartner'         => $optionCardPartner,
            'optionProvince'            => $optionProvince,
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

            $iCardBatchId   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iStatus        = isset($aPostData['status']) ? (int)$aPostData['status'] : 0;
            $sAct           = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'batch_id'              => $iCardBatchId,
                );

                $infoData = $this->hoCardBatchTable->getDataV4($aFilter);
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
                    'batch_id'              => $iCardBatchId,
                );

                $infoCardBatch = $this->hoCardBatchTable->getDataV3($aFilter);

                if (isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 3) {

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $infoCardBatch['card_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes']),
                        'status_step_old'       => $infoCardBatch['active_status'],
                        'status_step_new'       => $iStatus,
                    );
                    $iLogId = $this->hoCardInfoTable->addLogStatus($aLogData);

                    if ($iLogId > 0) {
                        $aDataUpdate = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'log_id'                => $iLogId
                        );
                        $this->hoCardInfoTable->updateStatus($aDataUpdate);
                    }
                }
            }

            echo $iCardBatchId;
            exit();
        }
    }

    protected function optionCardType()
    {
        return array(
            '0' => 'Trả sau',
            '1' => 'Trả trước',
        );
    }
}