<?php

namespace Card\Controller;

use Card\Form\GiveAwayForm;
use Card\Model\CardGiveAwayTable;
use Card\Model\CardInfoTable;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class GiveAwayController extends AbstractActionController
{
    private $cardInfoTable;
    private $cardGiveAwayTable;

    public function __construct(CardInfoTable $cardInfoTable, CardGiveAwayTable $cardGiveAwayTable)
    {
        $this->cardInfoTable        = $cardInfoTable;
        $this->cardGiveAwayTable    = $cardGiveAwayTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $oForm = new GiveAwayForm();

        $aDataCard = [];
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            $iType = isset($aPostData['type']) ? (int)$aPostData['type'] : 0;
            if ( $iType != 1 ) {
                $oForm->addInputFilter();
            }

            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();

                $aDataGiveAway = [
                    'company_id'            => $infoAccount->company_id,
                    'province_id'           => $infoAccount->province_id,
                    'card_partner_id'       => $infoAccount->id,
                ];


                if ( isset($aData['type']) && $aData['type'] == 1 ) {
                    $aDataGiveAway['type'] = 1;
                    $aDataGiveAway['send_type'] = 0;
                }
                else {
                    $aDataGiveAway['type'] = 0;
                    $aDataGiveAway['phone'] = $aData['phone'];
                    $aDataGiveAway['email'] = $aData['email'];
                }

                if ( isset($aPostData['cardData']) ) {
                    foreach ($aPostData['cardData'] as $iCardId => $sCardNumber) {
                        if ( $iCardId > 0 ) {
                            $aDataGiveAway['card_id'] = $iCardId;
                            $this->cardGiveAwayTable->add($aDataGiveAway);

                            $this->cardInfoTable->update($iCardId, ['card_partner_id' => 0]);
                        }
                    }
                }

                $this->flashMessenger()->addSuccessMessage('Thẻ đã chuyển thành công');
                return $this->redirect()->toRoute('card/give-away');
            }
            else {
                if ( isset($aPostData['cardData']) ) {
                    foreach ($aPostData['cardData'] as $key => $value) {
                        $aDataCard[] = [
                            'card_id'               => $key,
                            'card_number'           => '',
                            'card_number_show'      => $value,
                            'amount'                => 0,
                        ];
                    }
                }
            }

        }

        return new ViewModel([
            'oForm'         => $oForm,
            'aDataCard'     => $aDataCard
        ]);
    }
}