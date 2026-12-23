<?php

namespace Base\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Crypt\Password\Bcrypt;

use Base\Model\PartnerDepartmentTable;
use Base\Form\PartnerDepartmentForm;


class PartnerDepartmentController extends AbstractActionController
{
    private $departmentTable;

    public function __construct(PartnerDepartmentTable $departmentTable)
    {
        $this->departmentTable = $departmentTable;
    }

    // ---------------------------
    public function indexAction()
    {
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );

        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->departmentTable->getList($aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionStatus = $this->CommonOption()->optionStatus();

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'aPaginator'        => $aPaginator,
            'optionStatus'      => $optionStatus

        ]);
    }
    public function addAction()
    {
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );

        $oForm = new PartnerDepartmentForm($this->departmentTable, $aFilterOption);

        if ($this->getRequest()->isPost()) {

            $aPostData = $this->getRequest()->getPost()->toArray();

            $oForm->setData($aPostData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;
                $aData['partner_id']            = $this->CurrentAccount()->id;
                $aData['name']                  = $aData['name'];
                $aData['status']                = 1;

                $aData['createdate']            = date("Y-m-d H:i:s");
                $aData['modidate']              = date("Y-m-d H:i:s");

                unset($aData['csrf']);

                $this->departmentTable->add($aData);
                $this->flashMessenger()->addSuccessMessage('Bạn đã thêm thông tin phòng ban thành công.');
                return $this->redirect()->toRoute('base/partner-department');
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
            'id'                => $id,
        );

        $infoData = $this->departmentTable->getDataV2($aFilterData);

        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('base/partner-department');
            exit();
        }

        $oForm = new PartnerDepartmentForm($this->departmentTable, $aFilterData);

        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            if ($oForm->isValid()) {

                $aData = $oForm->getData();
                $aData['modidate'] = date("Y-m-d H:i:s");
                unset($aData['csrf']);

                // echo "<pre>";
                // print_r($aData);
                // echo "</pre>";
                // exit();

                $this->departmentTable->update($id, $aData);
                $this->flashMessenger()->addSuccessMessage('Bạn đã sửa thông tin phòng ban thành công.');
                return $this->redirect()->toRoute('base/partner-department');
            }
        }

        $oForm->setData($infoData);

        return new ViewModel([
            'infoData'      => $infoData,
            'oForm'         => $oForm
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

            $infoData = $this->departmentTable->getDataV2($aFilterData);

            // echo "<pre>";
            // print_r($infoData);
            // echo "</pre>";
            // exit();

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
            $aUpdateData['modidate'] = date("Y-m-d H:i:s");

            $this->departmentTable->update($id, $aUpdateData);

            echo 1;
            exit();
        }
        echo -1;
        exit();
    }
    // ----------------------------
}
