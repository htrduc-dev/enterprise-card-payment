<?php

namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

use Account\Model\CardPartnerPaymentTable;

class CardPartnerPaymentController extends AbstractActionController
{
    private $cardPartnerPaymentTable;

    public function __construct(CardPartnerPaymentTable $cardPartnerPaymentTable)
    {
        $this->cardPartnerPaymentTable = $cardPartnerPaymentTable;
    }

    public function indexAction()
    {
        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->CurrentAccount()->id,

            'pay_type'              => $this->params()->fromQuery('pay_type', -1),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );

        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        // echo "<pre>";
        // print_r($aFilter);
        // echo "</pre>";
        // exit();

        $oPaginator = $this->cardPartnerPaymentTable->getList($aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionPayType = array(
            '0' => 'Kế toán',
            '1' => 'Partner',
        );

        return new ViewModel(array(
            'aFilter' => $aFilter,
            'iOffset' => $iOffset,
            'oPaginator' => $oPaginator,
            'optionPayType' => $optionPayType,

        ));
    }
}
