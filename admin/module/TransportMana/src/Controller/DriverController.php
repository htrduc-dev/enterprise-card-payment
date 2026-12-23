<?php

namespace TransportMana\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use TransportMana\Model\DriverTable;
use Laminas\View\Model\ViewModel;
use TransportMana\Service\DriverManager;

class DriverController extends AbstractActionController
{
    private $driverTable;
    private $driverManager;

    public function __construct(DriverTable $driverTable, DriverManager $driverManager)
    {
        $this->driverTable = $driverTable;
        $this->driverManager = $driverManager;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'driver_phone'          => $this->params()->fromQuery('driver_phone'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->driverTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
        ]);
    }

    public function qrDataAction()
    {
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['driver_id']) ? (int)$aPostData['driver_id'] : 0;

            $aFilter = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'province_id'           => $this->CurrentAccount()->province_id,
                'driver_id'             => $id,
            );
            $infoData = $this->driverTable->getDataV2($aFilter);

            if (isset($infoData['id'])) {
                $sQrData = $this->driverManager->createQR($infoData);
                /*
                $aDataUpdate = array(
                    'qr_data' => $sQrData
                );
                $this->driverTable->update($id, $aDataUpdate);
                */
                echo $id;
            }
        }
        exit();
    }
}