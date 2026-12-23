<?php

namespace Base\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Crypt\Password\Bcrypt;

use Base\Model\ClientCardTable;

class ClientCardController extends AbstractActionController
{
    private $clientTable;

    public function __construct(ClientCardTable $clientTable)
    {
        $this->clientTable = $clientTable;
    }

    // ---------------------------
    public function indexAction()
    {
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'card_partner_id'   => $this->CurrentAccount()->id,

            'client_phone'      => $this->params()->fromQuery('client_phone'),
            'card_number'       => $this->params()->fromQuery('card_number'),
            'card_name'                 => $this->params()->fromQuery('card_name'),
            'card_type'                 => $this->params()->fromQuery('card_type', -1),

            'department_id'     => $this->params()->fromQuery('department_id'),
        );


        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->clientTable->getList($aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );

        $optionPartnerDepartment    = $this->PartnerDepartmentOption()->optionPartnerDepartment($aFilterOption);
        $optionPartnerStaff         = $this->PartnerStaffOption()->optionPartnerStaff($aFilterOption);
        $optionCardType = $this->optionCardType();

        return new ViewModel([
            'aFilter'                           => $aFilter,
            'iOffset'                           => $iOffset,
            'aPaginator'                        => $aPaginator,
            'optionPartnerDepartment'           => $optionPartnerDepartment,
            'optionPartnerStaff'                => $optionPartnerStaff,
            'optionCardType'                => $optionCardType,
        ]);
    }
    public function updateStatusAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData      = $oRequest->getPost()->toArray();
            $id         = isset($aData['id']) ? (int)$aData['id'] : 0;

            $aFilterData = array(
                'company_id'                => $this->CurrentAccount()->company_id,
                'province_id'               => $this->CurrentAccount()->province_id,
                'card_partner_id'           => $this->CurrentAccount()->id,
                'id'                        => $id,
            );

            $infoData = $this->clientTable->getDataV2($aFilterData);

            // echo "<pre>";
            // print_r($infoData);
            // echo "</pre>";
            // exit();

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            if ($infoData->is_deleted == 0) {
                $aUpdateData = array('is_deleted' => 1);
            }

            $this->clientTable->update($id, $aUpdateData);

            echo 1;
            exit();
        }
        echo -1;
        exit();
    }

    protected function optionCardType()
    {
        return array(
            '0' => 'Thẻ trả sau',
            '1' => 'Thẻ trả trước',
        );
    }
    // ---------------------------

}
