<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

use CardPartner\Model\CardPartnerPaymentTable;
use CardPartner\Model\CardPartnerTable;

use CardPartner\Form\CardPartnerPaymentForm;

class CardPartnerPaymentController extends AbstractActionController
{
    private $cardPartnerPaymentTable;
    private $cardPartnerTable;

    public function __construct(CardPartnerPaymentTable $cardPartnerPaymentTable, CardPartnerTable $cardPartnerTable)
    {
        $this->cardPartnerPaymentTable = $cardPartnerPaymentTable;
        $this->cardPartnerTable = $cardPartnerTable;
    }

    public function indexAction()
    {
        $oForm = new CardPartnerPaymentForm();

        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                $iCardPartnerId = $aData['card_partner_id'];
                $oCardPartner = $this->cardPartnerTable->getData($iCardPartnerId);


                $iAmount = $aData['amount'];

                if ($oCardPartner != null) {

                    if ($iAmount > 0 && $iAmount <= $oCardPartner['partner_debt']) {

                        $infoAccount = $this->CurrentAccount();
                        $aData['card_partner_id'] = $iCardPartnerId;
                        $aData['company_id']    = $infoAccount->company_id;
                        $aData['province_id']   = $infoAccount->province_id;

                        $aData['agency_id']     = $infoAccount->id;
                        $aData['old_balance']   = $oCardPartner['partner_debt'];
                        $aData['balance']       = $iAmount;
                        $aData['new_balance']   = $oCardPartner['partner_debt'] - $iAmount;
                        $aData['created_date']  = date("Y-m-d H:i:s");

                        unset($aData['amount']);
                        unset($aData['csrf']);

                        $this->cardPartnerPaymentTable->add($aData);

                        $aUpdateData['partner_debt'] = $aData['new_balance'];
                        $this->cardPartnerTable->update($iCardPartnerId, $aUpdateData);
                        
                        $this->flashMessenger()->addSuccessMessage('Thanh toán công nợ thành công!');
                    } 
                    else {
                        $this->flashMessenger()->addErrorMessage('Số tiền thanh toán không hợp lệ!');
                    }

                    return $this->redirect()->toUrl('/card-partner-payment/history');
                }
            }
        }

        return new ViewModel([
            'oForm' => $oForm,
        ]);
    }

    public function historyAction()
    {

        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerPaymentTable->getList($aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'agency_id'             => $this->CurrentAccount()->id,
        );
        $optionPartner = $this->CardPartnerOption()->optionCardPartner($aFilterOption);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'aPaginator'        => $aPaginator,
            'optionPartner'     => $optionPartner,

        ]);

        return new ViewModel();
    }
}
