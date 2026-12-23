<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CPRegisterTable;

class RegisterInfoController extends AbstractActionController
{

    private $cpRegisterTable;

    public function __construct(CPRegisterTable $cpRegisterTable)
    {
        $this->cpRegisterTable      = $cpRegisterTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'             => $this->params()->fromQuery('name'),
            'status'           => (int)$this->params()->fromQuery('status', -1),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cpRegisterTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionStatus'              => $this->optionLocalStatus(),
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

                $infoData = $this->cpRegisterTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 0) {

                    $aDataUpdate = array(
                        'status'                => 1,
                        'process_at'            => date('Y-m-d H:i:s'),
                        'process_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cpRegisterTable->update($infoData['id'], $aDataUpdate);
                }
            }
            echo $id;
            exit();
        }
    }

    protected function optionLocalStatus()
    {
        return array(
            '0' => 'Chưa xử lý',
            '1' => 'Đã liên hệ khách hàng & xử lý'
        );
    }
}