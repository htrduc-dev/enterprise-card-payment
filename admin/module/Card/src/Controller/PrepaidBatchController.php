<?php
namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Card\Model\CardInfoTable;
use Card\Model\CardBatchTable;
use CardPartner\Model\CardPartnerTable;

class PrepaidBatchController extends AbstractActionController
{
    private $cardInfoTable;
    private $cardBatchTable;
    private $cardPartnerTable;
    private $card_type = 1;
    
    public function __construct(CardInfoTable $cardInfoTable, CardBatchTable $cardBatchTable, CardPartnerTable $cardPartnerTable)
    {
        $this->cardInfoTable = $cardInfoTable;
        $this->cardBatchTable = $cardBatchTable;
        $this->cardPartnerTable = $cardPartnerTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'name'                  => $this->params()->fromQuery('name'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'active_status'         => $this->params()->fromQuery('active_status', -1),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardBatchTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }
        
        $optionStatus = $this->CommonOption()->optionCardStatus();
        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionStatus'          => $optionStatus,
            'optionCardPartner'     => $optionCardPartner
        ]);
    }
    
    public function statusCreationAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
            
            if ( $iCardBatchId > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );
                
                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                
                if ( isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 0 ) {
                    $aDataUpdate = array(
                        'active_status' => 2
                    );
                    $this->cardBatchTable->update($iCardBatchId, $aDataUpdate);
                    $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $this->card_type,
                        'action_type'           => 3,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $iCardBatchId;
            exit();
        }
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'active_status'         => 0,
            'name'                  => $this->params()->fromQuery('name'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardBatchTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionCardPartner'     => $optionCardPartner
        ]);
    }
    
    public function statusCensorAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
            
            if ( $iCardBatchId > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );
                
                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                
                if ( isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 2 ) {
                    $aDataUpdate = array(
                        'active_status' => 3
                    );
                    $this->cardBatchTable->update($iCardBatchId, $aDataUpdate);
                    $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $this->card_type,
                        'action_type'           => 3,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $iCardBatchId;
            exit();
        }
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'active_status'         => 2,
            'name'                  => $this->params()->fromQuery('name'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardBatchTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionCardPartner'     => $optionCardPartner
        ]);
    }
    
    public function statusExpertiseAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
            
            if ( $iCardBatchId > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );
                
                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                
                if ( isset($infoCardBatch['active_status']) && $infoCardBatch['active_status'] == 3 ) {
                    $aDataUpdate = array(
                        'active_status' => 1
                    );
                    $this->cardBatchTable->update($iCardBatchId, $aDataUpdate);
                    $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);
                    
                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_batch_id'         => $iCardBatchId,
                        'card_type'             => $this->card_type,
                        'action_type'           => 3,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardInfoTable->addLogAction($aLogData);
                }
            }
            echo $iCardBatchId;
            exit();
        }
        
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'active_status'         => 3,
            'name'                  => $this->params()->fromQuery('name'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
        );
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardBatchTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $infoCardPartner = $this->cardPartnerTable->getData($aFilter['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
            }
        }
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionCardPartner'     => $optionCardPartner
        ]);
    }
    
    public function openCardAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
            
            if ( $iCardBatchId > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );
                
                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                $aDataUpdate = array(
                    'unblock_status' => 1
                );
                $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);
                
                $aLogData = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_batch_id'         => $iCardBatchId,
                    'card_type'             => $this->card_type,
                    'action_type'           => 1,
                    'created_by'            => $this->CurrentAccount()->id,
                    'notes'                 => ''
                );
                $this->cardInfoTable->addLogAction($aLogData);
            }
            echo $iCardBatchId;
            exit();
        }
    }
    
    
    public function lockCardAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
            
            if ( $iCardBatchId > 0 ) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );
                
                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                $aDataUpdate = array(
                    'unblock_status' => 0
                );
                $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);
                
                $aLogData = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_batch_id'         => $iCardBatchId,
                    'card_type'             => $this->card_type,
                    'action_type'           => 2,
                    'created_by'            => $this->CurrentAccount()->id,
                    'notes'                 => ''
                );
                $this->cardInfoTable->addLogAction($aLogData);
            }
            echo $iCardBatchId;
            exit();
        }
    }
    
    
    public function changePinAction()
    {
        if ( $this->getRequest()->isPost() ) {
            
            $aPostData = $this->params()->fromPost();
            $sAct = isset($aPostData['act']) ? $aPostData['act'] : '';
            
            if ( $sAct == 'show' ) {
                $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'batch_id'              => $iCardBatchId,
                );
                
                $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                if ( !isset($infoCardBatch['id']) ) {
                    echo -1; exit();
                }
                
                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoCardBatch'       => $infoCardBatch,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            }
            elseif ( $sAct == 'update' ) {
                $iCardBatchId = isset($aPostData['batch_id']) ? (int)$aPostData['batch_id'] : 0;
                $sCardPin = trim($aPostData['card_pin']);
                
                if ( $iCardBatchId > 0 && !empty($sCardPin) ) {
                    $aFilter = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'batch_id'               => $iCardBatchId,
                    );
                    
                    $infoCardBatch = $this->cardBatchTable->getDataV2($aFilter);
                    if ( isset($infoCardBatch['id']) ) {
                        $sCardPinHash = $this->cardManager->createPin($sCardPin);
                        $aDataUpdate = array(
                            'card_pin' => $sCardPinHash
                        );
                        $this->cardInfoTable->updateByBatch($iCardBatchId, $aDataUpdate);
                        
                        $aLogData = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'province_id'           => $this->CurrentAccount()->province_id,
                            'card_batch_id'         => $iCardBatchId,
                            'card_type'             => $this->card_type,
                            'action_type'           => 4,
                            'created_by'            => $this->CurrentAccount()->id,
                            'notes'                 => ''
                        );
                        $this->cardInfoTable->addLogAction($aLogData);
                    }
                }
                echo $iCardBatchId;
                exit();
            }
        }
        
    }
}

