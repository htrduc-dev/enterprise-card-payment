<?php
namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Card\Model\CardRefundTransTable;
use Card\Model\CardPayTransTable;
use Card\Form\RefundForm;

class RefundController extends AbstractActionController
{
    private $cardRefundTransTable;
    private $cardPayTransTable;
    
    public function __construct(
        CardRefundTransTable $cardRefundTransTable,
        CardPayTransTable $cardPayTransTable
    ) {
        $this->cardRefundTransTable             = $cardRefundTransTable;
        $this->cardPayTransTable                = $cardPayTransTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'status'                => $this->params()->fromQuery('status', -1),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardRefundTransTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionStatus           = $this->CommonOption()->optionStatusRefund();
        
        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionStatus'      => $optionStatus,
        ]);
    }
    
    public function addAction()
    {
        $oForm = new RefundForm();
        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);
            
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $iTransId = isset($aData['trans_id']) ? (int)$aData['trans_id'] : 0;
                $infoTrans = $this->cardPayTransTable->getData($iTransId);
                if ( !isset($infoTrans['id']) ) {
                    return $this->redirect()->toUrl('/card/refund/add');
                }
                
                $aFilterRefund = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_pay_trans_id'     => $iTransId
                );
                $infoValidRefund = $this->cardRefundTransTable->validRefund($aFilterRefund);
                
                if ( isset($infoValidRefund['result']) && $infoValidRefund['result'] == 0 ) {
                    
                    $aDataRefund = [
                        'card_company_id'               => $infoTrans['card_company_id'],
                        'card_province_id'              => $infoTrans['card_province_id'],
                        'driver_company_id'             => $infoTrans['driver_company_id'],
                        'driver_province_id'            => $infoTrans['driver_province_id'],
                        'trans_id'                      => $infoTrans['id'],
                        'amount'                        => $infoTrans['paid_amount'],
                        'card_id'                       => $infoTrans['card_id'],
                        'card_number'                   => $infoTrans['card_number'],
                        'card_name'                     => $infoTrans['card_name'],
                        'card_mobile'                   => $infoTrans['card_mobile'],
                        'card_partner_id'               => $infoTrans['card_partner_id'],
                        'card_type'                     => $infoTrans['card_type'],
                        'created_at'                    => date('Y-m-d H:i:s'),
                        'created_by'                    => $this->CurrentAccount()->id,
                        'note'                          => $aData['note'],
                        'status'                        => 0,
                    ];
                    
                    
                    $iRefund = $this->cardRefundTransTable->add($aDataRefund);
                    if ( $iRefund > 0 ) {
                        
                        $this->cardPayTransTable->update($iTransId, ['refund_status' => 2]);
                        
                        /*
                        $aRefundFinish = array(
                            'company_id'    => $this->CurrentAccount()->company_id,
                            'province_id'   => $this->CurrentAccount()->province_id,
                            'trans_id'      => $aDataRefund['trans_id'],
                            'agency_id'     => $aDataRefund['created_by'],
                            'ref_no'        => $aDataRefund['trans_id'],
                            'note'          => $aData['note'],
                        );
                        $this->cardRefundTransTable->finishRefund($aRefundFinish);
                        */
                        
                        //$this->flashMessenger()->addSuccessMessage('Yêu cầu hoàn trả giao dịch đã được tạo. Vui lòng chờ kiểm duyệt');
                        //return $this->redirect()->toUrl('/card/refund/add?trans_id='. $iTransId);
                        return $this->redirect()->toRoute('card/refund');
                    }
                }
                
            }
        }
        
        $iTransId = (int)$this->params()->fromQuery('trans_id', 0);
        $infoTrans = $infoValidRefund = array();
        
        
        
        if ( $iTransId > 0 ) {
            $infoTrans = $this->cardPayTransTable->getData($iTransId);
            
            $aFilterRefund = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'province_id'           => $this->CurrentAccount()->province_id,
                'card_pay_trans_id'     => $iTransId
            );
            $infoValidRefund = $this->cardRefundTransTable->validRefund($aFilterRefund);
        }
        
        /*
        echo "<pre>";
        print_r($infoValidRefund);
        echo "</pre>";
        */
        
        $optionProvince     = $this->CommonOption()->optionProvince();
        $optionStatus       = $this->CommonOption()->optionStatusCardTrans();
        
        $oForm->get('trans_id')->setValue($iTransId);
        
        return new ViewModel([
            'oForm'                 => $oForm,
            'iTransId'              => $iTransId,
            'infoTrans'             => $infoTrans,
            'infoValidRefund'       => $infoValidRefund,
            'optionProvince'        => $optionProvince,
            'optionStatus'          => $optionStatus,
        ]);
        
    }
    
    public function processTransAction()
    {
        if ($this->getRequest()->isPost()) {
            
            $aPostData = $this->params()->fromPost();
            $iDataId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';
            
            if ($iDataId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'id'                    => $iDataId,
                );
                
                $infoData = $this->cardRefundTransTable->getDataV3($aFilter);
                
                if (isset($infoData['status']) && $infoData['status'] == 0) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;
                    
                    if ( $iStatus == 1 ) {
                        
                        $aFilterStatement = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'card_pay_trans_id'     => $infoData['trans_id']
                        );
                        $infoStatement = $this->cardPayTransTable->checkStatement($aFilterStatement);
                        $iStatementId = isset($infoStatement['id']) ? $infoStatement['id'] : 0;
                        
                        if ( isset($infoStatement['status']) && $infoStatement['status'] == 1  ) {
                            echo -2; exit();
                        }
                        else {
                            $aRefundFinish = array(
                                'company_id'            => $this->CurrentAccount()->company_id,
                                'province_id'           => $this->CurrentAccount()->province_id,
                                'refund_id'             => $infoData['id'],
                                'card_pay_trans_id'     => $infoData['trans_id'],
                                'agency_id'             => $this->CurrentAccount()->id,
                                'statement_id'          => $iStatementId,
                                'ref_no'                => $infoData['trans_id'] .'_HT_'. $infoData['id'],
                                'note'                  => $infoData['note'],
                            );
                            
                            $this->cardRefundTransTable->finishRefund($aRefundFinish);
                        }
                        
                    }
                    else {
                        $aDataUpdate = array(
                            'status'                => $iStatus,
                            'process_at'            => date('Y-m-d H:i:s'),
                            'process_by'            => $this->CurrentAccount()->id,
                            'process_note'          => trim($aPostData['notes'])
                        );
                        $this->cardRefundTransTable->update($iDataId, $aDataUpdate);
                        
                        $this->cardPayTransTable->update($infoData['trans_id'], ['refund_status' => 0]);
                    }
                    
                }
            }
            echo $iDataId;
            exit();
        }
    }
    
}

