<?php
namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CardPartnerPaymentTable;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerStatementTable;
use CardPartner\Form\CardPartnerPayForm;

class PaymentController extends AbstractActionController
{
    
    private $cpTable;
    private $cpPaymentTable;
    private $cpStatementTable;
    
    public function __construct(CardPartnerTable $cpTable, CardPartnerPaymentTable $cpPaymentTable, CardPartnerStatementTable $cpStatementTable)
    {
        $this->cpTable              = $cpTable;
        $this->cpPaymentTable       = $cpPaymentTable;
        $this->cpStatementTable     = $cpStatementTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id'),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'agency_id'                 => $this->params()->fromQuery('agency_id'),
            'from-date'                 => $this->params()->fromQuery('from-date', date('d-m-Y')),
            'to-date'                   => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cpPaymentTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        $optionProvince     = $this->CommonOption()->optionProvince();
        $optionStatus = $this->CommonOption()->paymentStatus();
        
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
            'optionProvince'            => $optionProvince,
            'optionStatus'              => $optionStatus,
        ]);
    }
    
    public function addAction()
    {
        $iCardPartnerId     = (int)$this->params()->fromQuery('card_partner_id', 0);
        $iStatementId       = (int)$this->params()->fromQuery('statement_id', 0);
        
        $iMaxAmount = $this->validatePayment();
        $oForm = new CardPartnerPayForm($iMaxAmount);
        
        $aResultPayment = [];
        if ($this->getRequest()->isPost()) {
            
            $aRequestData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            
            $oForm->setData($aRequestData);
            
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $iCardPartnerId = isset($aData['card_partner_id']) ? (int)$aData['card_partner_id'] : 0;
                $iStatementId   = isset($aData['statement_id']) ? (int)$aData['statement_id'] : 0;
                
                
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'statement_id'      => $iStatementId,
                );
                $infoStatement = $this->cpStatementTable->getDataV3($aFilterData);
                
                if ( isset($infoStatement['id']) && $infoStatement['status'] == 1 ) {
                    
                    $aDataPayment = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'card_partner_id'   => $iCardPartnerId,
                        'statement_id'      => $iStatementId,
                        'amount'            => $aData['amount'],
                        'pay_type'          => 0,
                        'amount_type'       => 0,
                        'agency_id'         => $this->CurrentAccount()->id,
                        'note'              => $aData['note'],
                        'uuid_form'         => $aData['csrf'],
                    );
                    $aResultPayment = $this->cpPaymentTable->payment($aDataPayment);
                    
                    if ( isset($aResultPayment['result']) && $aResultPayment['result'] == 1 ) {
                        return $this->redirect()->toUrl('/card-partner/payment');
                    }
                    
                }
            }
        }
        
        
        $infoCardPartner = $infoStatement = $optionCardPartner = $optionStatement = array();
        if ( $iCardPartnerId > 0 ) {
            $infoCardPartner = $this->cpTable->getData($iCardPartnerId);
            
            if ( isset($infoCardPartner->id) ) {
                $sSelectName = $infoCardPartner->name;
                $optionCardPartner[$iCardPartnerId] = $sSelectName;
                $oForm->get('card_partner_id')->setValueOptions($optionCardPartner);
                $oForm->get('card_partner_id')->setValue($iCardPartnerId);
                
                $optionStatement = $this->optionLocalStatement($iCardPartnerId);
                $oForm->get('statement_id')->setValueOptions($optionStatement);
            }
        }
        
        if ( $iStatementId > 0 ) {
            $infoStatement = $this->cpStatementTable->getDataV4($iStatementId);
            $oForm->get('statement_id')->setValue($iStatementId);
        }
        else {
            if ( count($optionStatement) == 1 ) {
                foreach ($optionStatement as $key => $val ) {
                    $iStatementId = (int)$key;
                }
                if ( $iStatementId > 0 ) {
                    $infoStatement = $this->cpStatementTable->getDataV4($iStatementId);
                    $oForm->get('statement_id')->setValue($iStatementId);
                }
            }
        }
        
        return new ViewModel([
            'oForm'                     => $oForm,
            'infoCardPartner'           => $infoCardPartner,
            'infoStatement'             => $infoStatement,
            'aResultPayment'            => $aResultPayment,
        ]);
    }
    
    public function confirmAction()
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
            
            $iDataId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';
            
            if ($iDataId > 0) {
                
                $aFilterData = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'data_id'           => $iDataId,
                );
                $infoData = $this->cpPaymentTable->getDataV3($aFilterData);
                
                if (isset($infoData['status']) && $infoData['status'] == 0) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;
                    
                    $aDataUpdate = array(
                        'status'                => $iStatus,
                        'process_at'            => date('Y-m-d H:i:s'),
                        'process_by'            => $this->CurrentAccount()->id,
                        'process_note'          => trim($aPostData['notes'])
                    );
                    $this->cpPaymentTable->update($iDataId, $aDataUpdate);
                    
                    if ( $iStatus == 1 ) {
                        
                        $infoStatement = $this->cpStatementTable->getDataV4($infoData['statement_id']);
                        if ( (int)$infoStatement['adjust_payment_amount'] > 0 ) {
                            $aDataPayment = array(
                                'company_id'        => $this->CurrentAccount()->company_id,
                                'payment_id'        => $infoData['id'],
                                'agency_id'         => $this->CurrentAccount()->id,
                                'notes'             => trim($aPostData['notes']),
                            );
                            $this->cpPaymentTable->confirmPaymentAdjust($aDataPayment);
                        }
                        else {
                            $aDataPayment = array(
                                'company_id'        => $this->CurrentAccount()->company_id,
                                'payment_id'        => $infoData['id'],
                                'agency_id'         => $this->CurrentAccount()->id,
                                'notes'             => trim($aPostData['notes']),
                            );
                            $this->cpPaymentTable->confirmPayment($aDataPayment);
                        }
                        
                    }
                    
                }
            }
            echo $iDataId;
            exit();
        }
    }
    
    protected function validatePayment()
    {
        $iCardPartnerId     = isset($_POST['card_partner_id']) ? (int)$_POST['card_partner_id'] : 0;
        $iStatementId       = isset($_POST['statement_id']) ? (int)$_POST['statement_id'] : 0;
        
        $iMaxAmount = 0;
        if ( $iCardPartnerId > 0 && $iStatementId > 0 ) {
            $infoStatement = $this->cpStatementTable->getDataV4($iStatementId);
            if ( isset($infoStatement->id) ) {
                if ( $iCardPartnerId != $infoStatement->card_partner_id ) {
                    return $this->redirect()->toUrl('/card-partner/statement/pay');
                }
                
                if ( (int)$infoStatement['adjust_payment_amount'] > 0 ) {
                    $iMaxAmount = (int)$infoStatement['adjust_payment_amount'] - (int)$infoStatement['amount_paid'];
                }
                else {
                    $iMaxAmount = (int)$infoStatement['amount_after_discount'] - (int)$infoStatement['amount_paid'];
                }
            }
        }
        
        return $iMaxAmount;
    }
    
    protected function optionLocalStatement($iCardPartnerId)
    {
        $aResult            = array();
        if ( $iCardPartnerId > 0 ) {
            $infoAccount = $this->CurrentAccount();
            $aFilter = array(
                'company_id'                => $infoAccount->company_id,
                'card_partner_id'           => $iCardPartnerId,
                'status'                    => 1
            );
            
            $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
            if ($iHeadquarter == 1) {
                $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
            }
            else {
                $aFilter['province_id'] = $infoAccount->province_id;
            }
            
            $infoAccount = $this->CurrentAccount();
            $aData = $this->cpStatementTable->getOption($aFilter);
            foreach ($aData as $item) {
                $sName = '';
                if (!empty($item['deb_statement_tdate'])) {
                    $oDateTime = new \DateTime($item['deb_statement_tdate']);
                    $sName = 'Tháng '. $oDateTime->format('m-Y');
                }
                
                $aResult[$item['id']] = $sName;
            }
        }
        
        return $aResult;
    }
}

