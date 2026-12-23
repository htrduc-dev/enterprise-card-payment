<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOCardInfoTable;
use HeadOffice\Model\HOCardBatchTable;
use HeadOffice\Model\HOCardPartnerTable;
use HeadOffice\Export\CardExport;

class CardPostpaidController extends AbstractActionController
{
    private $hoCardInfoTable;
    private $hoCardBatchTable;
    private $hoCardPartnerTable;

    private $card_type = 0;

    public function __construct(HOCardInfoTable $hoCardInfoTable, HOCardBatchTable $hoCardBatchTable, HOCardPartnerTable $hoCardPartnerTable)
    {
        $this->hoCardInfoTable          = $hoCardInfoTable;
        $this->hoCardBatchTable         = $hoCardBatchTable;
        $this->hoCardPartnerTable       = $hoCardPartnerTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'province_id'           => $this->params()->fromQuery('province_id', 0),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_name'             => $this->params()->fromQuery('card_name'),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'customer_code'         => $this->params()->fromQuery('customer_code'),
            'contract_code'         => $this->params()->fromQuery('contract_code'),
            'select_partner_name'   => $this->params()->fromQuery('select_partner_name', ''),
            'mobile'                => $this->params()->fromQuery('mobile'),
            'active_status'         => $this->params()->fromQuery('active_status', -1),
            'unblock_status'        => $this->params()->fromQuery('unblock_status', -1),
            'card_class'            => $this->params()->fromQuery('card_class', -1),
            'source'                => $this->params()->fromQuery('source', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );
        
        
        $optionProvince     = $this->CommonOption()->optionProvince();
        $optionStatus       = $this->StatusOption()->optionCardStatus();
        $optionUnblock      = $this->StatusOption()->optionCardUnblock();
        $optionCardClass    = $this->CardOption()->optionCardClass();
        $optionSource       = $this->CardOption()->optionSource();
        
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->hoCardInfoTable->getList($infoAccount, $aFilter);
            
            $aOption = array(
                'filter'                    => $aFilter,
                'optionProvince'            => $optionProvince,
                'optionStatus'              => $optionStatus,
                'optionUnblock'             => $optionUnblock,
                'optionSource'              => $optionSource,
            );
            
            $oCardExport = new CardExport();
            $oCardExport->exportPostpaid($aResult, $aOption);
            exit();
        }
        
        
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->hoCardInfoTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionBatch = array();
        if ((int)$aFilter['card_batch_id'] > 0) {
            $infoCardBatch = $this->hoCardBatchTable->getData($aFilter['card_batch_id']);
            if (isset($infoCardBatch['id'])) {
                $optionBatch = array(
                    $infoCardBatch['id'] => $infoCardBatch['name']
                );
            }
        }

        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = $aFilter['select_partner_name'];
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionBatch'           => $optionBatch,
            'optionCardPartner'     => $optionCardPartner,
            'optionProvince'        => $optionProvince,
            'optionCardClass'       => $optionCardClass,
            'optionStatus'          => $optionStatus,
            'optionUnblock'         => $optionUnblock,
            'optionSource'          => $optionSource,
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
                    'card_id'               => $id,
                );

                $infoData = $this->hoCardInfoTable->getDataV4($aFilter);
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
            } 
            elseif ($sAct == 'update') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'card_id'               => $id,
                );

                $infoData = $this->hoCardInfoTable->getDataV2($aFilter);
                if (isset($infoData['active_status']) && $infoData['active_status'] == 3) {

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'created_by'            => $this->CurrentAccount()->id,
                        'card_id'               => $id,
                        'status_new'            => $iStatus,
                        'action_type'           => 3,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->hoCardInfoTable->updateActiveStatus($aLogData);
                }
            }

            echo $id;
            exit();
        }
    }
}