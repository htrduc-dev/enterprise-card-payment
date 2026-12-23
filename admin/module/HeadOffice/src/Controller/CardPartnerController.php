<?php

namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use HeadOffice\Model\HOCardPartnerTable;
use CardPartner\Form\CardPartnerEditForm;
use CardPartner\Model\CardPartnerFileTable;
use HeadOffice\Model\HOCardPartnerContractTable;
use HeadOffice\Model\HOCPReqUpdTable;
use HeadOffice\Export\CardPartnerExport;
use Account\Model\AgencyTable;
use Laminas\Crypt\Password\Bcrypt;
use Application\Service\SendMailer;
use Setting\Model\AttachedFileTable;

class CardPartnerController extends AbstractActionController
{
    private $aGlobalConfig;
    private $hoCardPartnerTable;
    private $hoCPContractTable;
    private $hoCPReqUpdTable;
    private $agencyTable;
    private $attachedFileTable;

    public function __construct(
        $aGlobalConfig,
        HOCardPartnerTable $hoCardPartnerTable,
        HOCardPartnerContractTable $hoCPContractTable,
        HOCPReqUpdTable $hoCPReqUpdTable,
        AgencyTable $agencyTable,
        AttachedFileTable $attachedFileTable
    ) {
        $this->aGlobalConfig        = $aGlobalConfig;
        $this->hoCardPartnerTable   = $hoCardPartnerTable;
        $this->hoCPContractTable    = $hoCPContractTable;
        $this->hoCPReqUpdTable      = $hoCPReqUpdTable;
        $this->agencyTable          = $agencyTable;
        $this->attachedFileTable    = $attachedFileTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => $this->params()->fromQuery('province_id', 0),
            'name'                      => $this->params()->fromQuery('name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'type'                      => (int)$this->params()->fromQuery('type', -1),
            'status'                    => (int)$this->params()->fromQuery('status', -1),
            'request_update_status'     => (int)$this->params()->fromQuery('request_update_status', -1),
            'act'                       => (int)$this->params()->fromQuery('act', 0),
        );

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
        $optionYesNo            = $this->CommonOption()->optionYesNo();
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();
        $optionDiscount         = $this->SettingOption()->optionDiscount($aFilterOption);

        if ($aFilter['act'] == 2) {
            $aResult = $this->hoCardPartnerTable->getList($infoAccount, $aFilter);

            $aOption = array(
                'filter'                    => $aFilter,
                'optionProvince'            => $optionProvince,
                'optionStatus'              => $optionStatus,
                'optionPartnerType'         => $optionPartnerType,
                'optionPartnerGroup'        => $optionPartnerGroup,
                'optionDiscount'            => $optionDiscount,
            );

            $oCardPartnerExport = new CardPartnerExport();
            $oCardPartnerExport->export($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->hoCardPartnerTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);



        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerType'         => $optionPartnerType,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
            'optionYesNo'               => $optionYesNo,
        ]);
    }

    public function viewAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['card_partner_id']) ? (int)$aPostData['card_partner_id'] : 0;

            $aFilter = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'card_partner_id'       => $id,
            );
            $infoData = $this->hoCardPartnerTable->getDataView($aFilter);
            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }


            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
            );
            $optionDiscount         = $this->SettingOption()->optionDiscount($aFilterOption);
            $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
            $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();

            $viewModel = new ViewModel();
            $viewModel->setVariables(array(
                'infoData'                  => $infoData,
                'optionPartnerType'         => $optionPartnerType,
                'optionPartnerGroup'        => $optionPartnerGroup,
                'optionDiscount'            => $optionDiscount,
            ));
            $viewModel->setTerminal(true);
            return $viewModel;
        }
        exit();
    }

    public function editAction()
    {
        $sToken = $this->params()->fromQuery('token');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            return $this->redirect()->toRoute('head-office/card-partner-contract');
            exit();
        }

        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'card_partner_id'   => $id,
        );
        $infoData = $this->hoCardPartnerTable->getDataV3($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('head-office/card-partner');
            exit();
        }


        $oForm = new CardPartnerEditForm($this->hoCardPartnerTable, $infoData);

        $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
        $oForm->get('partner_type')->setValueOptions($optionPartnerType);

        $optionPartnerGroup = $this->CardPartnerOption()->optionPartnerGroup();
        $oForm->get('vip_type')->setValueOptions($optionPartnerGroup);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $infoData['province_id'],
        );
        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        if (count($optionAgency) > 0) {
            $oForm->get('agency_followup')->setValueOptions($optionAgency);
        }

        $optionBusinessAreas = $this->CommonOption()->optionBusinessAreas();
        $oForm->get('business_areas_id')->setValueOptions($optionBusinessAreas);

        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {

                $aData = $oForm->getData();

                if ($aData['partner_type'] == 1) {
                    $aData['partner_cmt'] = $aData['partner_code_type'];
                } else {
                    $aData['tax_code'] = $aData['partner_code_type'];
                }
                unset($aData['partner_code_type']);

                if (isset($aData['business_areas_id']) && isset($optionBusinessAreas[$aData['business_areas_id']])) {
                    $aData['business_areas'] = $optionBusinessAreas[$aData['business_areas_id']];
                }

                $aData['modidate'] = date("Y-m-d H:i:s");
                unset($aData['csrf']);

                if (empty($aData['date_sign']))       unset($aData['date_sign']);
                if (empty($aData['date_expire']))     unset($aData['date_expire']);
                if (empty($aData['date_kyquy']))      unset($aData['date_kyquy']);
                if (empty($aData['date_pay_kyquy']))  unset($aData['date_pay_kyquy']);

                $this->hoCardPartnerTable->update($id, $aData);

                return $this->redirect()->toRoute('head-office/card-partner');
            }
            else {
                
                $iParentId = isset($aPostData['parent_id']) ? $aPostData['parent_id'] : 0;
                if ( $iParentId > 0 ) {
                    $infoParentPartner = $this->hoCardPartnerTable->getData($iParentId);
                    if ( isset($infoParentPartner->id) ) {
                        $optionParentPartner = [
                            $infoParentPartner->id => $infoParentPartner->name
                        ];
                        $oForm->get('parent_id')->setValueOptions($optionParentPartner);
                    }
                }
                
            }
            
        }
        else {
            
            if ($infoData->partner_type == 1) {
                $infoData->partner_code_type = $infoData->partner_cmt;
            } else {
                $infoData->partner_code_type = $infoData->tax_code;
            }
            
            if ( $infoData->parent_id > 0 ) {
                $infoParentPartner = $this->hoCardPartnerTable->getData($infoData->parent_id);
                if ( isset($infoParentPartner->id) ) {
                    $optionParentPartner = [
                        $infoParentPartner->id => $infoParentPartner->name
                    ];
                    $oForm->get('parent_id')->setValueOptions($optionParentPartner);
                }
                
            }
            
            $oForm->setData($infoData);
        }
        

        return new ViewModel([
            'infoData'      => $infoData,
            'oForm'         => $oForm
        ]);
    }

    public function confirmExpertiseAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData      = $this->params()->fromPost();
            $sTokenData     = !empty($aPostData['token_data']) ? trim($aPostData['token_data']) : '';
            $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
            $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
            if (!$bolPermission) {
                echo -1;
                exit();
            }


            $id         = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $iStatus    = isset($aPostData['status']) ? (int)$aPostData['status'] : 0;
            $sAct       = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($sAct == 'show') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->hoCardPartnerTable->getDataV4($aFilter);
                if (!isset($infoData['id'])) {
                    echo -1;
                    exit();
                }

                $viewModel = new ViewModel();
                $viewModel->setVariables(array(
                    'infoData'          => $infoData,
                    'sTokenData'        => $sTokenData,
                ));
                $viewModel->setTerminal(true);
                return $viewModel;
            } 
            elseif ($sAct == 'update') {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->hoCardPartnerTable->getDataV3($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 3) {

                    $aDataUpdate = array(
                        'status'            => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->hoCardPartnerTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'partner_type'          => $infoData['partner_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => $iStatus,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->hoCardPartnerTable->addLogAction($aLogData);

                    //-- send mail
                    if ( $iStatus == 1 ) {
                        $this->CommonFunction()->sendMailCardPartnerLogin($id);
                    }
                }
            }


            echo $id;
            exit();
        }
    }

    public function requestUpdateAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData  = $this->params()->fromPost();
            $id         = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
            $sAct       = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'data_id'               => $id,
                );

                $infoData = $this->hoCPReqUpdTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 0) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;
                    
                    // Kiểm tra MST
                    if ( $iStatus == 1 && !empty($infoData['tax_code']) ) {
                        $infoCardPartner = $this->hoCardPartnerTable->getData($infoData['card_partner_id']);
                        if ( isset($infoCardPartner['partner_type']) && $infoCardPartner['partner_type'] != 4 ) {
                            
                            if ( $infoCardPartner['partner_type'] == 1 ) {
                                $sPartnerCodeType = $infoData['partner_cmt'];
                            }
                            else {
                                $sPartnerCodeType = $infoData['tax_code'];
                            }
                            $aFilterCheck = array(
                                'company_id'            => $infoCardPartner['company_id'],
                                'partner_type'          => $infoCardPartner['partner_type'],
                                'partner_code_type'     => $sPartnerCodeType,
                                'id'                    => $infoCardPartner['id'],
                            );
                            $infoCheckResult = $this->hoCardPartnerTable->checkExistCodeType($aFilterCheck);
                            if ( isset($infoCheckResult['id']) ) {
                                echo -2;
                                exit();
                            }
                        }
                    }
                    

                    $aDataUpdate = array(
                        'status'                => $iStatus,
                        'process_at'            => date('Y-m-d H:i:s'),
                        'process_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->hoCPReqUpdTable->update($infoData['id'], $aDataUpdate);

                    if ( $iStatus == 1 ) {
                        $aFilterPending = array(
                            'data_id'           => $id,
                            'card_partner_id'   => $infoData['card_partner_id']
                        );
                        $infoDataPending = $this->hoCPReqUpdTable->checkPartnerPending($aFilterPending);
                        if ( !isset($infoDataPending['id']) ) {
                            $iRequestUpdateStatus = 0;
                        } 
                        else {
                            $iRequestUpdateStatus = 1;
                        }

                        $aUpdate = array(
                            'request_update_status' => $iRequestUpdateStatus
                        );
                        if ( !empty($infoData['name']) ) {
                            $aUpdate['name'] = $infoData['name'];
                        }
                        if ( isset($infoData['vip_type']) && $infoData['vip_type'] > 0 ) {
                            $aUpdate['vip_type'] = $infoData['vip_type'];
                        }
                        if ( !empty($infoData['tax_code']) ) {
                            $aUpdate['tax_code'] = $infoData['tax_code'];
                        }
                        if ( !empty($infoData['tel']) ) {
                            $aUpdate['tel'] = $infoData['tel'];
                        }
                        if ( !empty($infoData['email']) ) {
                            $aUpdate['email'] = $infoData['email'];
                        }
                        if ( !empty($infoData['address']) ) {
                            $aUpdate['address'] = $infoData['address'];
                        }
                        if ( !empty($infoData['invoice_address']) ) {
                            $aUpdate['invoice_address'] = $infoData['invoice_address'];
                        }
                        if ( !empty($infoData['representative_man']) ) {
                            $aUpdate['representative_man'] = $infoData['representative_man'];
                        }
                        if ( !empty($infoData['orc_code']) ) {
                            $aUpdate['orc_code'] = $infoData['orc_code'];
                        }
                        if ( !empty($infoData['orc_sale_code']) ) {
                            $aUpdate['orc_sale_code'] = $infoData['orc_sale_code'];
                        }
                        if ( !empty($infoData['orc_po_code']) ) {
                            $aUpdate['orc_po_code'] = $infoData['orc_po_code'];
                        }
                        
                        $this->hoCardPartnerTable->update($infoData['card_partner_id'], $aUpdate);
                        
                        $aFilterFile = [
                            'company_id'    => $infoData['company_id'],
                            'object_id'     => $infoData['id'],
                            'object_table'  => 'card_partner_req_upd',
                        ];
                        $aFile = $this->attachedFileTable->getListV2($aFilterFile);
                        if ( count($aFile) > 0 ) {
                            foreach ($aFile as $itemFile) {
                                $aAddFile = array(
                                    'company_id'        => $itemFile['company_id'],
                                    'province_id'       => $itemFile['province_id'],
                                    'created_by'        => $itemFile['created_by'],
                                    'status'            => $itemFile['status'],
                                    'caption'           => $itemFile['caption'],
                                    'source'            => $itemFile['source'],
                                    'type'              => $itemFile['type'],
                                    'size'              => $itemFile['size'],
                                    'object_id'         => $infoData['card_partner_id'],
                                    'object_table'      => 'card_partner',
                                );
                                $this->attachedFileTable->add($aAddFile);
                            }
                        }
                    }
                    else {
                        $this->hoCardPartnerTable->update($infoData['card_partner_id'], ['request_update_status' => 0]);
                    }
                }
            }
            echo $id;
            exit();
        }

        $id = (int)$this->params()->fromQuery('id');
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'card_partner_id'   => $id,
        );
        $infoData = $this->hoCardPartnerTable->getDataV3($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('head-office/card-partner');
            exit();
        }

        $aRequestUpdate         = $this->hoCPReqUpdTable->getListByPartner($aFilterData);
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();

        return new ViewModel([
            'infoData'              => $infoData,
            'aRequestUpdate'        => $aRequestUpdate,
            'optionPartnerGroup'    => $optionPartnerGroup,
            'aConfig'               => $this->aGlobalConfig['img_static'],
        ]);
    }

    
}