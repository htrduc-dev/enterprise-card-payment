<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\CPReqUpdTable;
use CardPartner\Form\RequestUpdateForm;

class RequestUpdateController extends AbstractActionController
{

    private $aGlobalConfig;
    private $cardPartnerTable;
    private $cpRequestUpdateTable;

    public function __construct($aGlobalConfig, CardPartnerTable $cardPartnerTable, CPReqUpdTable $cpRequestUpdateTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->cardPartnerTable         = $cardPartnerTable;
        $this->cpRequestUpdateTable     = $cpRequestUpdateTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpRequestUpdateTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();
        $optionStatus           = $this->optionLocalStatus();
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerGroup'        => $optionPartnerGroup,
            'optionStatus'              => $optionStatus,
        ]);
    }

    public function addAction()
    {
        $oForm = new RequestUpdateForm();
        
        $optionPartnerGroup = $this->CardPartnerOption()->optionPartnerGroup();
        $oForm->get('vip_type')->setValueOptions($optionPartnerGroup);

        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );

            $oForm->setData($aPostData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;

                if (!empty($aData['attached_file']['tmp_name'])) {
                    $srcFile = $aData['attached_file']['tmp_name'];
                    $aDataFile = array(
                        'object_table'  => 'card_partner_req_upd',
                        'type'          => $aData['attached_file']['type'],
                        'size'          => $aData['attached_file']['size'],
                    );
                    $aDataFile['source'] = $this->CommonManageFile()->copyFile($srcFile);
                }


                unset($aData['attached_file']);
                unset($aData['csrf']);

                $id = $this->cpRequestUpdateTable->add($aData);
                if ( isset($aData['card_partner_id']) && $aData['card_partner_id'] > 0 ) {
                    $iPartnerId = (int)$aData['card_partner_id'];
                    $this->cardPartnerTable->update($iPartnerId, ['request_update_status' => 1]);
                }

                if ($id > 0) {
                    $aDataFile = array(
                        'object_id'     => $id,
                        'object_table'  => 'card_partner_req_upd'
                    );
                    $this->CommonManageFile()->saveMulti($this->CurrentAccount(), $aDataFile);
                }

                return $this->redirect()->toRoute('card-partner/request-update');
            } else {
                $iPartnerId = (int)$oForm->get('card_partner_id')->getValue();
                if ($iPartnerId > 0) {
                    $infoCardPartner = $this->cardPartnerTable->getData($iPartnerId);
                    if (isset($infoCardPartner['id'])) {
                        $aCardPartnerSelect = array(
                            $infoCardPartner['id'] => $infoCardPartner['name']
                        );
                        $oForm->get('card_partner_id')->setValueOptions($aCardPartnerSelect);
                    }
                }
            }
        }

        return new ViewModel([
            'oForm' => $oForm,
        ]);
    }

    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'data_id'       => $id
        );
        $infoData = $this->cpRequestUpdateTable->getDataV2($aFilter);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card-partner/request-update');
            exit();
        }

        if ( $infoData['status'] == 1 ) {
            return $this->redirect()->toRoute('card-partner/request-update');
            exit();
        }

        $oForm = new RequestUpdateForm();
        
        $optionPartnerGroup = $this->CardPartnerOption()->optionPartnerGroup();
        $oForm->get('vip_type')->setValueOptions($optionPartnerGroup);

        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $aData['status'] = 0;
                
                unset($aData['csrf']);

                $this->cpRequestUpdateTable->update($id, $aData);

                if ( isset($aData['card_partner_id']) && $aData['card_partner_id'] > 0 ) {
                    $iPartnerId = (int)$aData['card_partner_id'];
                    if ($iPartnerId != $infoData['card_partner_id']) {
                        $this->cardPartnerTable->update($infoData['card_partner_id'], ['request_update_status' => 0]);
                        
                        /*
                        $aFilterPending = array(
                            'data_id'           => $id,
                            'card_partner_id'   => $infoData['card_partner_id']
                        );
                        $infoDataPending = $this->cpRequestUpdateTable->checkPartnerPending($aFilterPending);
                        if (isset($infoDataPending['id'])) {
                            $this->cardPartnerTable->update($infoData['card_partner_id'], ['request_update_status' => 1]);
                        }
                        */
                    }
                    $this->cardPartnerTable->update($iPartnerId, ['request_update_status' => 1]);
                }

                return $this->redirect()->toRoute('card-partner/request-update');
            } 
        }

        if (isset($infoData['card_partner_id']) && $infoData['card_partner_id'] > 0) {
            $infoCardPartner = $this->cardPartnerTable->getData($infoData['card_partner_id']);
            if (isset($infoCardPartner['id'])) {
                $aCardPartnerSelect = array(
                    $infoCardPartner['id'] => $infoCardPartner['name']
                );
                $oForm->get('card_partner_id')->setValueOptions($aCardPartnerSelect);
            }
        }

        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'infoData'              => $infoData,
        ]);
    }


    public function updateStatusAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'data_id'               => $id,
                );

                $infoData = $this->cpRequestUpdateTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 0) {

                    $aDataUpdate = array(
                        'status'                => 1,
                        'process_at'            => date('Y-m-d H:i:s'),
                        'process_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpRequestUpdateTable->update($infoData['id'], $aDataUpdate);
                }
            }
            echo $id;
            exit();
        }
    }

    protected function optionLocalStatus()
    {
        return [
            '0' => 'Khởi tạo',
            '1' => 'Đã duyệt',
            '2' => 'Từ chối',
        ];
    }
}