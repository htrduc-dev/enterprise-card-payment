<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use HeadOffice\Form\CardWarehouseForm;
use HeadOffice\Form\CardWarehouseTransferForm;
use HeadOffice\Model\HOCardInfoTable;
use HeadOffice\Model\HOCardWarehouseTable;
use Laminas\View\Model\ViewModel;
use Report\Model\ReportCardWarehouseTable;


class CardWarehouseController extends AbstractActionController
{
    private $hoCardWarehouseTable;
    private $hoCardInfoTable;
    private $reportCardWarehouseTable;

    public function __construct(
        HoCardWarehouseTable $hoCardWarehouseTable,
        HOCardInfoTable $hoCardInfoTable,
        ReportCardWarehouseTable $reportCardWarehouseTable
    )
    {
        $this->hoCardWarehouseTable     = $hoCardWarehouseTable;
        $this->hoCardInfoTable          = $hoCardInfoTable;
        $this->reportCardWarehouseTable = $reportCardWarehouseTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'              => $this->params()->fromQuery('name', ''),
            'code'              => $this->params()->fromQuery('code', ''),
            'card_gift'         => $this->params()->fromQuery('card_gift', -1),
            'from-date'             => $this->params()->fromQuery('from-date', ''),
            'to-date'               => $this->params()->fromQuery('to-date', ''),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->hoCardWarehouseTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionCardGift = $this->CardOption()->optionCardGift();
        $optionType = $this->optionLocalType();

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionCardGift'        => $optionCardGift,
            'optionType'            => $optionType,
        ]);
    }

    public function addAction()
    {
        $infoAccount = $this->CurrentAccount();
        $oForm = new CardWarehouseForm();

        $sErrorMessage = '';
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();

                $aData['company_id']            = $infoAccount->company_id;
                $aData['created_by']            = $infoAccount->id;
                $aData['type']                  = 1;

                unset($aData['csrf']);


                $iWarehouseId = $this->hoCardWarehouseTable->add($aData);
                if ($iWarehouseId) {
                    $aDataProcess = [
                        'company_id' => $infoAccount->company_id,
                        'warehouse_id' => $iWarehouseId,
                        'card_gift' => $aData['card_gift'],
                        'number' =>  $aData['number_of_card']
                    ];
                    $infoResult = $this->hoCardWarehouseTable->processImportData($aDataProcess);

                    if ( isset($infoResult['result']) && $infoResult['result'] == 0 ) {
                        $aDataReport = [
                            'company_id' => $infoAccount->company_id,
                            'object_id' => $iWarehouseId,
                            'type' => 1,
                        ];
                        $this->reportCardWarehouseTable->add($aDataReport);

                        return $this->redirect()->toUrl('/head-office/card-warehouse');
                    }
                    else {
                        $sErrorMessage = 'Lỗi tạo dữ liệu thẻ (01)';
                    }
                }
                else {
                    $sErrorMessage = 'Lỗi tạo dữ liệu thẻ (02)';
                }

            }
        }

        return new ViewModel([
            'oForm'                 => $oForm,
            'sErrorMessage'         => $sErrorMessage,
        ]);
    }

    public function transferAction()
    {
        $infoAccount = $this->CurrentAccount();
        $oForm = new CardWarehouseTransferForm();

        $optionProvince     = $this->CommonOption()->optionProvinceWarehouse();

        $oForm->get('export_province_id')->setValueOptions($optionProvince);
        $oForm->get('import_province_id')->setValueOptions($optionProvince);

        $sErrorMessage = '';
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);

            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();

                $aFilter = [
                    'company_id' => $infoAccount->company_id,
                    'province_id' => $aData['export_province_id'],
                    'card_gift' => $aData['card_gift']
                ];
                $iTotalCard = $this->hoCardInfoTable->getTotalWarehouse($aFilter);

                if ($aData['number_of_card'] > $iTotalCard) {
                    $sErrorMessage = 'Số lượng thẻ yêu cầu lớn hơn số lượng thẻ trong kho.';
                }
                else {
                    if ($aData['export_province_id'] != $aData['import_province_id']) {

                        $aData['company_id']            = $infoAccount->company_id;
                        $aData['created_by']            = $infoAccount->id;
                        $aData['type']                  = 2;

                        unset($aData['csrf']);
                        $iWarehouseId = $this->hoCardWarehouseTable->add($aData);

                        $aDataTransfer = [
                            'company_id' => $infoAccount->company_id,
                            'warehouse_id' => $iWarehouseId,
                            'export_province_id' => $aData['export_province_id'],
                            'import_province_id' => $aData['import_province_id'],
                            'card_gift' => $aData['card_gift'],
                            'number' => $aData['number_of_card'],
                        ];
                        $this->hoCardWarehouseTable->transfer($aDataTransfer);

                        if ( $iWarehouseId > 0 ) {
                            $aDataReport = [
                                'company_id' => $infoAccount->company_id,
                                'object_id' => $iWarehouseId,
                                'type' => 2,
                            ];
                            $this->reportCardWarehouseTable->add($aDataReport);
                        }

                        return $this->redirect()->toUrl('/head-office/card-warehouse');
                    }
                    else {
                        $sErrorMessage = 'Đơn vị nhận và đơn vị chuyển không được trùng nhau.';
                    }

                }
            }
        }

        return new ViewModel([
            'oForm'                 => $oForm,
            'sErrorMessage'         => $sErrorMessage,
        ]);
    }

    public function optionLocalType()
    {
        return array(
            '1' => 'Nhập kho tổng',
            '2' => 'Chuyển kho'
        );
    }

}