<?php

namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Account\Model\AgencyTable;
use Account\Form\AgencyForm;
use Laminas\Crypt\Password\Bcrypt;
use Account\Form\AgencyChangePassForm;
use Laminas\View\Model\JsonModel;

class AgencyController extends AbstractActionController
{

    private $agencyTable;

    public function __construct(AgencyTable $agencyTable)
    {
        $this->agencyTable = $agencyTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'role_id'       => $this->params()->fromQuery('role_id', 0),
            'username'      => $this->params()->fromQuery('username'),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->agencyTable->getList($aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $aFilterOption = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'agency_id'     => $this->CurrentAccount()->id,
            'role_id'       => $this->CurrentAccount()->role_id,
            'super_admin'   => $this->CurrentAccount()->super_admin,
            'lead_group'    => $this->CurrentAccount()->lead_group,
        );
        $optionRole = $this->AccountOption()->optionRole($aFilterOption);
        $optionStatus = $this->CommonOption()->optionStatus();


        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'aPaginator'            => $aPaginator,
            'optionRole'            => $optionRole,
            'optionStatus'          => $optionStatus
        ]);
    }

    public function addAction()
    {
        $infoData = array(
            'id' => 0,
            'company_id' => $this->CurrentAccount()->company_id
        );
        $oForm = new AgencyForm('create', $this->agencyTable, $infoData);

        $aFilterOption = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'agency_id'     => $this->CurrentAccount()->id,
            'role_id'       => $this->CurrentAccount()->role_id,
            'super_admin'   => $this->CurrentAccount()->super_admin,
            'lead_group'    => $this->CurrentAccount()->lead_group,
        );
        $optionRole = $this->AccountOption()->optionRole($aFilterOption);
        $oForm->get('role_id')->setValueOptions($optionRole);

        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);

        $sError = '';
        $aSelectedProvince = [];
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $aData['created_user_id']       = $this->CurrentAccount()->id;
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;

                if (isset($aPostData['province']) && count($aPostData['province']) > 0) {
                    $aData['province_list'] = implode(",", $aPostData['province']);
                    
                    $iProvinceAccount = $this->CurrentAccount()->province_id;
                    if ( !in_array($iProvinceAccount, $aPostData['province']) ) {
                        $aSelectedProvince = $aPostData['province'];
                        $aData['province_id'] = isset($aSelectedProvince[0]) ? (int)$aSelectedProvince[0] : 0;
                    }
                } 
                else {
                    $aData['province_list'] = $this->CurrentAccount()->province_id;
                }

                $oBcrypt = new Bcrypt();
                $aData['password'] = $oBcrypt->create($aData['password']);

                unset($aData['confirm_password']);
                unset($aData['csrf']);

                $this->agencyTable->add($aData);
                return $this->redirect()->toRoute('account/agency');
            } 
            else {
                $aError = $oForm->getMessages();
                if ( isset($aError['csrf']) ) {
                    $sError = 'Lỗi! thời gian thực thi hết hiệu lực.';
                }
                
                if ( isset($aPostData['province']) ) {
                    $aSelectedProvince = $aPostData['province'];
                }
            }
        }

        $optionProvince = $this->CommonOption()->optionProvinceByAgency($aFilterOption);
        return new ViewModel([
            'oForm'                 => $oForm,
            'sError'                => $sError,
            'optionProvince'        => $optionProvince,
            'aSelectedProvince'     => $aSelectedProvince,
        ]);
    }

    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        $aFilter = array(
            'id'            => $id,
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
        );
        $infoData = $this->agencyTable->getDataV2($aFilter);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('account/agency');
            exit();
        }

        if ($this->CurrentAccount()->super_admin != 1) {
            if ($infoData['id'] == $this->CurrentAccount()->id) {
                return $this->redirect()->toRoute('account/agency');
                exit();
            }
        }
        
        
        $oForm = new AgencyForm('update', $this->agencyTable, $infoData);

        $aFilterOption = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'agency_id'     => $this->CurrentAccount()->id,
            'role_id'       => $this->CurrentAccount()->role_id,
            'super_admin'   => $this->CurrentAccount()->super_admin,
            'lead_group'    => $this->CurrentAccount()->lead_group,
        );
        $optionRole = $this->AccountOption()->optionRole($aFilterOption);
        $oForm->get('role_id')->setValueOptions($optionRole);

        $optionStatus = $this->CommonOption()->optionStatus();
        $oForm->get('status')->setValueOptions($optionStatus);

        $sError = '';
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                if (isset($aPostData['province'])) {
                    $aData['province_list'] = implode(",", $aPostData['province']);
                    
                    $iProvinceAccount = $this->CurrentAccount()->province_id;
                    if ( !in_array($iProvinceAccount, $aPostData['province']) ) {
                        $aSelectedProvince = $aPostData['province'];
                        $aData['province_id'] = isset($aSelectedProvince[0]) ? (int)$aSelectedProvince[0] : 0;
                    }
                }
                else {
                    $aData['province_list'] = $this->CurrentAccount()->province_id;
                }

                $aData['modified'] = date('Y-m-d H:i:s');

                unset($aData['csrf']);

                $this->agencyTable->update($id, $aData);
                return $this->redirect()->toRoute('account/agency');
            }
            else {
                $aError = $oForm->getMessages();
                if ( isset($aError['csrf']) ) {
                    $sError = 'Lỗi! thời gian thực thi hết hiệu lực.';
                }
            }
        }

        $optionProvince = $this->CommonOption()->optionProvinceByAgency($aFilterOption);

        //$infoData = (array)$infoData;
        /*
        echo "<pre>";
        print_r($infoData);
        echo "</pre>";
        exit();
        */

        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'sError'                => $sError,
            'optionProvince'        => $optionProvince,
            'infoData'              => $infoData,
        ]);
    }

    public function changePasswordAction()
    {
        $id = (int)$this->params()->fromQuery('id');
        $infoData = $this->agencyTable->getData($id);

        $oForm = new AgencyChangePassForm();

        if ($this->getRequest()->isPost()) {
            $aData = $this->params()->fromPost();
            $oForm->setData($aData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $oBcrypt = new Bcrypt();
                $aDataUpdate = array(
                    'password' => $oBcrypt->create($aData['new_password'])
                );
                $this->agencyTable->update($id, $aDataUpdate);

                $this->flashMessenger()->addSuccessMessage('Thay đổi mật khẩu thành công.');
                return $this->redirect()->toUrl('/account/agency/change-password?id=' . $id);
            }
        }

        return new ViewModel([
            'oForm' => $oForm
        ]);
    }

    public function updateStatusAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData = $oRequest->getPost()->toArray();
            $id = isset($aData['id']) ? $aData['id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'id'            => $id,
                    'company_id'    => $this->CurrentAccount()->company_id,
                    'province_id'   => $this->CurrentAccount()->province_id,
                );
                $infoData = $this->agencyTable->getDataV2($aFilter);

                if (isset($infoData['id'])) {
                    if ($infoData['status'] == 1) {
                        $this->agencyTable->update($id, ['status' => 0]);
                    } else {
                        $this->agencyTable->update($id, ['status' => 1]);
                    }
                }
            }
            echo $id;
        }
        exit();
    }

    public function searchSelectAction()
    {
        $aResult = array();
        $sKeyword = $this->params()->fromQuery('keyword');
        if (!empty($sKeyword)) {
            $aFilter = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'keyword'           => $sKeyword
            );

            $infoAccount = $infoAccount = $this->CurrentAccount();
            $aResult = $this->agencyTable->searchSelect($infoAccount, $aFilter);
        }

        return new JsonModel($aResult);
    }
}