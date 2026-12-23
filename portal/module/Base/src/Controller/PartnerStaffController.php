<?php

namespace Base\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Crypt\Password\Bcrypt;

use Base\Model\PartnerStaffTable;
use Base\Form\AddPartnerStaffForm;
use Base\Form\EditPartnerStaffForm;

use Card\Model\CardInfoTable;
use Account\Model\CardPartnerTable;
use Base\Model\ClientCardTable;


class PartnerStaffController extends AbstractActionController
{
    private $staffTable;
    private $cardInfoTable;
    private $cardPartnerTable;
    private $clientCardTable;

    public function __construct(
        PartnerStaffTable $staffTable,
        CardInfoTable $cardInfoTable,
        CardPartnerTable $cardPartnerTable,
        ClientCardTable $clientCardTable
    ) {
        $this->staffTable           = $staffTable;
        $this->cardInfoTable        = $cardInfoTable;
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->clientCardTable      = $clientCardTable;
    }

    // ---------------------------

    public function indexAction()
    {
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
            'name'              => $this->params()->fromQuery('name'),
            'status'            => (int)$this->params()->fromQuery('status', 1),
            'department_id'     => $this->params()->fromQuery('department_id'),
        );
        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        $aPaginator = $this->staffTable->getList($aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );
        $optionPartnerDepartment = $this->PartnerDepartmentOption()->optionPartnerDepartmentFull($aFilterOption);
        $optionStatus = $this->CommonOption()->optionStatus();
        // ---------------
        $optionChucDanh = $this->CommonOption()->optionChucDanh();
        // ---------------
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerDepartment'   => $optionPartnerDepartment,
            'optionStatus'              => $optionStatus,
            'optionChucDanh'            => $optionChucDanh,
        ]);
    }
    public function addAction()
    {
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );
        $oForm = new AddPartnerStaffForm($this->staffTable, $aFilterOption);
        $optionPartnerDepartment = $this->PartnerDepartmentOption()->optionPartnerDepartment($aFilterOption);
        $oForm->get('department_id')->setValueOptions($optionPartnerDepartment);
        // ---------------
        $optionChucDanh = $this->CommonOption()->optionChucDanh();
        $oForm->get('chuc_danh')->setValueOptions($optionChucDanh);
        // ---------------
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();

            // === kiem tra han muc ========================================
            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'id'                => $this->CurrentAccount()->id,
            );
            $infoData = $this->cardPartnerTable->getDataV2($aFilterData);
            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $aData = array(
                'han_muc_thang'     => $oFilterNumber->filter($aPostData['han_muc_thang']),
                'han_muc_ngay'      => $oFilterNumber->filter($aPostData['han_muc_ngay']),
            );
            if ((int)$aData['han_muc_thang'] < (int)$aData['han_muc_ngay']) {
                $this->flashMessenger()->addErrorMessage('Hạn mức tháng không được nhỏ hơn hạn mức ngày.');
                return $this->redirect()->toRoute('base/partner-staff');
            } else if ((int)$infoData['partner_limit'] < (int)$aData['han_muc_thang'] || (int)$infoData['partner_limit'] < (int)$aData['han_muc_ngay']) {
                $this->flashMessenger()->addErrorMessage('Hạn mức công ty không được nhỏ hơn hạn mức tháng hoặc hạn mức ngày.');
                return $this->redirect()->toRoute('base/partner-staff');
            }
            // -------------------------------------------------------------
            $oForm->setData($aPostData);
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $aData['company_id']    = $this->CurrentAccount()->company_id;
                $aData['province_id']   = $this->CurrentAccount()->province_id;
                $aData['partner_id']    = $this->CurrentAccount()->id;

                $aData['name']          = strtoupper($aData['name']);
                // $aData['mobile']        = $aData['mobile'];
                // $aData['email']         = $aData['email'];
                if ($aData['han_muc_ngay'] == 0) {
                    $aData['han_muc_ngay'] = $aData['han_muc_thang'];
                }

                $aData['create_date'] = date("Y-m-d H:i:s");

                unset($aData['csrf']);
                $this->staffTable->add($aData);
                $this->flashMessenger()->addSuccessMessage('Bạn đã thêm thông tin nhân viên thành công.');
                return $this->redirect()->toRoute('base/partner-staff');
            }
        }
        return new ViewModel([
            'oForm' => $oForm,
        ]);
    }
    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
            'id'               => $id,
        );
        $infoData = $this->staffTable->getDataV2($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('base/partner-staff');
            exit();
        }
        
        $aFilterClientCard = array(
            'company_id'            => $infoData->company_id,
            'card_partner_id'       => $infoData->partner_id,
            'staff_id'              => $infoData->id,
            'card_mobile'           => $infoData->mobile,
        );
        $infoClientCard = $this->clientCardTable->getDataByStaff($aFilterClientCard);
        
        $oForm = new EditPartnerStaffForm($this->staffTable, $aFilterData);
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );
        $optionPartnerDepartment = $this->PartnerDepartmentOption()->optionPartnerDepartment($aFilterOption);
        $oForm->get('department_id')->setValueOptions($optionPartnerDepartment);
        // ---------------
        $optionChucDanh = $this->CommonOption()->optionChucDanh();
        $oForm->get('chuc_danh')->setValueOptions($optionChucDanh);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            
            // === kiem tra han muc ========================================
            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'id'                => $this->CurrentAccount()->id,
            );
            $infoPartner = $this->cardPartnerTable->getDataV2($aFilterData);
            if (!isset($infoPartner['id'])) {
                echo -1;
                exit();
            }
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $aData = array(
                'han_muc_thang'     => $oFilterNumber->filter($aPostData['han_muc_thang']),
                'han_muc_ngay'      => $oFilterNumber->filter($aPostData['han_muc_ngay']),
            );
            if ((int)$aData['han_muc_thang'] < (int)$aData['han_muc_ngay']) {
                $this->flashMessenger()->addErrorMessage('Hạn mức tháng không được nhỏ hơn hạn mức ngày.');
                return $this->redirect()->toRoute('base/partner-staff');
            } 
            else if ((int)$infoPartner['partner_limit'] < (int)$aData['han_muc_thang'] || (int)$infoPartner['partner_limit'] < (int)$aData['han_muc_ngay']) {
                $this->flashMessenger()->addErrorMessage('Hạn mức công ty không được nhỏ hơn hạn mức tháng hoặc hạn mức ngày.');
                return $this->redirect()->toRoute('base/partner-staff');
            }
            
            // -------------------------------------------------------------
            $oForm->setData($aPostData);
            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $aData['create_date']           = date("Y-m-d H:i:s");
                $aData['name']                  = strtoupper($aData['name']);
                if ($aData['han_muc_ngay'] == 0) {
                    $aData['han_muc_ngay'] = $aData['han_muc_thang'];
                }
                unset($aData['csrf']);
                $this->staffTable->update($id, $aData);
                
                //------- Update card info
                // if ( $infoData['department_id'] != $aData['department_id'] ) {
                    $aFilterStaff = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'card_partner_id'   => $this->CurrentAccount()->id,
                        'staff_id'          => $infoData['id'],
                    );
                    
                    $aCard = $this->cardInfoTable->getListByStaff($aFilterStaff);
                    foreach ($aCard as $item) {
                        $aDataCard = [
                            'card_limit'        => $aData['han_muc_thang'],
                            'card_limit_day'    => $aData['han_muc_ngay'],
                            'department_id'     => $aData['department_id']
                        ];
                        $this->cardInfoTable->update($item['id'], $aDataCard);
                    }
                //}
                
                $sSuccessMessage = '';
                // -------------- update phone card --------- 
                if ( $infoData['mobile'] != $aData['mobile'] ) {
                    /*
                    $aFilterMobile = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'card_partner_id'   => $this->CurrentAccount()->id,
                        'mobile'            => $infoData['mobile'],
                    );
                    $aCard = $this->cardInfoTable->getListByMobile($aFilterMobile);
                    */
                    $aFilterStaff = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'card_partner_id'   => $this->CurrentAccount()->id,
                        'staff_id'          => $infoData['id'],
                    );
                    $aCard = $this->cardInfoTable->getListByStaff($aFilterStaff);
                    
                    foreach ($aCard as $item) {
                        if ( $item['active_status'] != 4 ) {
                            $aDataCard = [];
                            $aDataCard['mobile'] = $aData['mobile'];
                            $this->cardInfoTable->update($item['id'], $aDataCard);
                        }
                    }
                    
                    if ( isset($infoClientCard->id) ) {
                        $this->clientCardTable->unlink($infoClientCard->id);
                        $sSuccessMessage = 'Thay đổi SDT thành công! Vui lòng liên kết lại thẻ để tiếp tục sử dụng.';
                    }
                }
                
                
                if ( empty($sSuccessMessage) ) {
                    $sSuccessMessage = "Bạn đã sửa thông tin nhân viên thành công.";
                }
                $this->flashMessenger()->addSuccessMessage($sSuccessMessage);
                return $this->redirect()->toRoute('base/partner-staff');
            }
        }
        
        
        $oForm->setData($infoData);
        return new ViewModel([
            'infoData'          => $infoData,
            'oForm'             => $oForm,
            'infoClientCard'    => $infoClientCard,
        ]);
    }
    public function updateStatusAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData      = $oRequest->getPost()->toArray();
            $id         = isset($aData['id']) ? (int)$aData['id'] : 0;
            $aFilterData = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'partner_id'        => $this->CurrentAccount()->id,
                'id'                => $id,
            );
            $infoData = $this->staffTable->getDataV2($aFilterData);
            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }
            $status = $infoData->status;
            if ($status == 1) {
                $aUpdateData = array('status' => 0);
            } else {
                $aUpdateData = array('status' => 1);
            }
            $aUpdateData['create_date'] = date("Y-m-d H:i:s");

            $this->staffTable->update($id, $aUpdateData);
            echo 1;
            exit();
        }
        echo -1;
        exit();
    }
    // ---------------------------
}
