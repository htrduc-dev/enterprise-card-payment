<?php

namespace CardPartner\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Form\CardPartnerAddForm;
use CardPartner\Form\CardPartnerEditForm;
use CardPartner\Form\CardPartnerChangePassForm;
use Laminas\Crypt\Password\Bcrypt;
use CardPartner\Model\CardPartnerContractTable;
use CardPartner\Model\CardPartnerFileTable;
use CardPartner\Export\CPCommonExport;

class CPCommonController extends AbstractActionController
{
    private $aGlobalConfig;
    private $cardPartnerTable;
    private $cpContractTable;
    private $cpFileTable;

    public function __construct($aGlobalConfig, CardPartnerTable $cardPartnerTable, CardPartnerContractTable $cpContractTable, CardPartnerFileTable $cpFileTable)
    {
        $this->aGlobalConfig        = $aGlobalConfig;
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->cpContractTable      = $cpContractTable;
        $this->cpFileTable          = $cpFileTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'type'                      => $this->params()->fromQuery('type', -1),
            'status'                    => $this->params()->fromQuery('status', -1),
            'import_id'                 => (int)$this->params()->fromQuery('import_id', 0),
            'province_id'               => (int)$this->params()->fromQuery('province_id', 0),
            'act'                       => $this->params()->fromQuery('act', 0),
        );

        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();

        
        if ($aFilter['act'] == 2) {
            $sFilename = 'danh-sach-khach-hang.xlsx';
            $sFile = $_SERVER['DOCUMENT_ROOT'];
            $sFile = $sFile . DIRECTORY_SEPARATOR . 'file';
            $sFile = $sFile . DIRECTORY_SEPARATOR . 'DSKH01';
            $sFile = $sFile . DIRECTORY_SEPARATOR . date('YmdH');
            $sFile = $sFile . DIRECTORY_SEPARATOR . $sFilename;

            if ( file_exists($sFile) ) {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader("Xlsx");
                $spreadsheet = $reader->load($sFile);

                $oWriter = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment;filename="' . $sFilename . '"');
                header('Cache-Control: max-age=0');
                header('Cache-Control: max-age=1');

                header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
                header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
                header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
                header('Pragma: public'); // HTTP/1.0

                $oWriter->save('php://output');
                exit();
            } 
            else {
                $aResult = $this->cardPartnerTable->getListGlobal($infoAccount, $aFilter);
                $aOption = array(
                    'filter'                    => $aFilter,
                    'optionProvince'            => $optionProvince,
                    'optionStatus'              => $optionStatus,
                    'optionPartnerType'         => $optionPartnerType,
                    'optionPartnerGroup'        => $optionPartnerGroup,
                    'infoAccount'               => $infoAccount,
                );

                $oCardTransExport = new CPCommonExport();
                $oCardTransExport->export($aResult, $aOption);
            }

            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;

        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerTable->getListGlobal($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerType'         => $optionPartnerType,
            'optionStatus'              => $optionStatus,
            'optionProvince'            => $optionProvince,
        ]);
    }

    public function statusCreationAction()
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

            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 0) {
                    $aDataUpdate = array(
                        'status'            => 2,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'partner_type'          => $infoData['partner_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => $infoData['status'],
                        'status_step_new'       => 2,
                        'type'                  => 1,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'status'                    => 0,
            'type'                      => $this->params()->fromQuery('type', -1),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;

        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerTable->getListPendingV2($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerType'         => $optionPartnerType,
            'optionStatus'              => $optionStatus,
        ]);
    }


    public function statusCensorAction()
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

            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 2) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 3;
                    else                        $iStatus = 0;

                    $aDataUpdate = array(
                        'status'            => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);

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
                    $this->cardPartnerTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                      => $this->params()->fromQuery('name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'status'                    => 2,
            'type'                      => $this->params()->fromQuery('type', -1),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;

        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerTable->getListPendingV2($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerType'         => $optionPartnerType,
            'optionStatus'              => $optionStatus,
        ]);
    }


    public function statusExpertiseAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['partner_id']) ? (int)$aPostData['partner_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 3) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;

                    $aDataUpdate = array(
                        'status'            => $iStatus,
                        'process_at'        => date('Y-m-d H:i:s'),
                        'process_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);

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
                    $this->cardPartnerTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'name'                      => $this->params()->fromQuery('name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'tax_code'                  => $this->params()->fromQuery('tax_code'),
            'status'                    => 3,
            'type'                      => $this->params()->fromQuery('type', -1),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->cardPartnerTable->getListPendingV2($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);

        $optionPartnerType      = $this->CardPartnerOption()->optionPartnerType();
        $optionStatus           = $this->StatusOption()->optionCardPartnerStatus();
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionPartnerType'         => $optionPartnerType,
            'optionStatus'              => $optionStatus,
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

            $infoData = $this->cardPartnerTable->getDataView($aFilter);
            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
            );
            $optionDiscount = $this->SettingOption()->optionDiscount($aFilterOption);

            $aFile = $this->cpFileTable->fetchData($aFilter);

            $optionPartnerType = $this->CardPartnerOption()->optionPartnerType();
            $optionPartnerGroup = $this->CardPartnerOption()->optionPartnerGroup();

            $viewModel = new ViewModel();
            $viewModel->setVariables(array(
                'infoData'                  => $infoData,
                'optionPartnerType'         => $optionPartnerType,
                'optionPartnerGroup'        => $optionPartnerGroup,
                'optionDiscount'            => $optionDiscount,
                'aFile'                     => $aFile,
                'aConfig'                   => $this->aGlobalConfig['img_static'],
            ));
            $viewModel->setTerminal(true);
            return $viewModel;
        }
        exit();
    }

    public function addAction()
    {
        $infoAccount = $this->CurrentAccount();
        $infoData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_type'      => $this->params()->fromPost('partner_type', -1),
        );
        $oForm = new CardPartnerAddForm($this->cardPartnerTable, $infoData);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );

        $optionPartnerType = $this->CardPartnerOption()->optionPartnerType();
        $oForm->get('partner_type')->setValueOptions($optionPartnerType);

        $optionPartnerGroup = $this->CardPartnerOption()->optionPartnerGroup();
        $oForm->get('vip_type')->setValueOptions($optionPartnerGroup);

        $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        if (count($optionAgency) > 0) {
            $oForm->get('agency_followup')->setValueOptions($optionAgency);
            $oForm->get('agency_followup')->setValue($this->CurrentAccount()->id);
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

                $aData['agency_id']     = $this->CurrentAccount()->id;
                $aData['company_id']    = $this->CurrentAccount()->company_id;
                $aData['province_id']   = $this->CurrentAccount()->province_id;


                if ($aData['partner_type'] == 1) {
                    $aData['partner_cmt']           = $aData['partner_code_type'];
                } else {
                    $aData['tax_code']              = $aData['partner_code_type'];
                    $aData['invoice_tax_code']      = $aData['tax_code'];
                }

                if (isset($aData['business_areas_id']) && isset($optionBusinessAreas[$aData['business_areas_id']])) {
                    $aData['business_areas'] = $optionBusinessAreas[$aData['business_areas_id']];
                }

                $infoCompanyConfig = $this->CommonFunction()->getInfoCompanyConfig($infoAccount);
                if ( isset($infoCompanyConfig['id']) ) {
                    $iDebtStatementDay = isset($infoCompanyConfig['debt_statement_day']) ? (int)$infoCompanyConfig['debt_statement_day'] : 0;
                    $aData['debt_statement_day'] = $iDebtStatementDay;
                }


                $aData['invoice_address']           = $aData['address'];
                $aData['create_date']               = date("Y-m-d H:i:s");
                $aData['modidate']                  = date("Y-m-d H:i:s");

                unset($aData['partner_code_type']);
                unset($aData['confirm_password']);
                unset($aData['csrf']);

                if (empty($aData['date_sign'])) unset($aData['date_sign']);
                if (empty($aData['date_expire'])) unset($aData['date_expire']);
                if (empty($aData['date_kyquy'])) unset($aData['date_kyquy']);
                if (empty($aData['date_pay_kyquy'])) unset($aData['date_pay_kyquy']);

                $aData['card_partner_id'] = $this->cardPartnerTable->add($aData);
                if ((int)$aData['card_partner_id'] > 0) {
                    $sCode = $this->cardPartnerTable->generateCode($aData);

                    $aUpdate = array(
                        'partner_username'          => $sCode,
                        'customer_code'             => $sCode,
                    );
                    $this->cardPartnerTable->update($aData['card_partner_id'], $aUpdate);

                    $aDataFile = array(
                        'object_id'     => $aData['card_partner_id'],
                        'object_table'  => 'card_partner'
                    );
                    $this->CommonManageFile()->saveMulti($this->CurrentAccount(), $aDataFile);
                }

                return $this->redirect()->toRoute('card-partner/cpcommon');
            } 
            else {
                $iParentId = isset($aPostData['parent_id']) ? $aPostData['parent_id'] : 0;
                if ($iParentId > 0) {
                    $infoParentPartner = $this->cardPartnerTable->getData($iParentId);
                    if (isset($infoParentPartner->id)) {
                        $optionParentPartner = [
                            $infoParentPartner->id => $infoParentPartner->name
                        ];
                        $oForm->get('parent_id')->setValueOptions($optionParentPartner);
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
        $sToken = $this->params()->fromQuery('token');
        $aDataToken = $this->CommonFunction()->deTokenRequestUri($sToken);
        $bolPermission = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            return $this->redirect()->toRoute('card-partner/cpcommon');
            exit();
        }


        $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'card_partner_id'   => $id,
        );
        $infoData = $this->cardPartnerTable->getDataV2($aFilterData);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card-partner/cpcommon');
            exit();
        }


        if ($infoData['status'] == 1 || $infoData['status'] == 3) {
            return $this->redirect()->toRoute('card-partner/cpcommon');
            exit();
        }

        if (isset($_POST['partner_type']) && $_POST['partner_type'] > 0) {
            $infoData['partner_type'] = (int)$_POST['partner_type'];
        }
        $oForm = new CardPartnerEditForm($this->cardPartnerTable, $infoData);

        /*
        echo "<pre>";
        print_r($infoData);
        echo "</pre>";
        */

        $optionPartnerType = $this->CardPartnerOption()->optionPartnerType();
        $oForm->get('partner_type')->setValueOptions($optionPartnerType);

        $optionPartnerGroup = $this->CardPartnerOption()->optionPartnerGroup();
        $oForm->get('vip_type')->setValueOptions($optionPartnerGroup);

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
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

                if (empty($aData['date_sign']))       unset($aData['date_sign']);
                if (empty($aData['date_expire']))     unset($aData['date_expire']);
                if (empty($aData['date_kyquy']))      unset($aData['date_kyquy']);
                if (empty($aData['date_pay_kyquy']))  unset($aData['date_pay_kyquy']);

                unset($aData['csrf']);
                $this->cardPartnerTable->update($id, $aData);

                return $this->redirect()->toRoute('card-partner/cpcommon');
            } else {

                $iParentId = isset($aPostData['parent_id']) ? $aPostData['parent_id'] : 0;
                if ($iParentId > 0) {
                    $infoParentPartner = $this->cardPartnerTable->getData($iParentId);
                    if (isset($infoParentPartner->id)) {
                        $optionParentPartner = [
                            $infoParentPartner->id => $infoParentPartner->name
                        ];
                        $oForm->get('parent_id')->setValueOptions($optionParentPartner);
                    }
                }
            }
        } else {

            if ($infoData->partner_type == 1) {
                $infoData->partner_code_type = $infoData->partner_cmt;
            } else {
                $infoData->partner_code_type = $infoData->tax_code;
            }

            if ($infoData->parent_id > 0) {
                $infoParentPartner = $this->cardPartnerTable->getData($infoData->parent_id);
                if (isset($infoParentPartner->id)) {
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
            'oForm'         => $oForm,
        ]);
    }

    public function deleteAction()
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

            $id = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $id,
                );

                $infoData = $this->cardPartnerTable->getDataV2($aFilter);
                if (isset($infoData['status']) && $infoData['status'] == 0) {
                    $aDataUpdate = array(
                        'is_deleted'        => 1,
                        'deleted_at'        => date('Y-m-d H:i:s'),
                        'deleted_by'        => $this->CurrentAccount()->id,
                        'notes'             => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'card_partner_id'       => $id,
                        'partner_type'          => $infoData['partner_type'],
                        'created_by'            => $this->CurrentAccount()->id,
                        'status_step_old'       => $infoData['status'],
                        'type'                  => 4,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->cardPartnerTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }
    }

    public function changePasswordAction()
    {
        $id = (int)$this->params()->fromQuery('id');

        $oForm = new CardPartnerChangePassForm();

        if ($this->getRequest()->isPost()) {
            $aData = $this->params()->fromPost();
            $oForm->setData($aData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();


                $bcrypt = new Bcrypt();
                $passwordHash = $bcrypt->create($aData['new_password']);
                $aData['partner_pass'] = $passwordHash;

                $aData['modidate'] = date("Y-m-d H:i:s");
                unset($aData['new_password']);
                unset($aData['confirm_password']);
                unset($aData['csrf']);

                $this->cardPartnerTable->update($id, $aData);
                return $this->redirect()->toUrl('/card-partner/cpcommon');
            }
        }

        return new ViewModel([
            'oForm' => $oForm
        ]);
    }


    protected function copyFile($srcFile)
    {
        $sFileName = basename($srcFile);
        $sResult = '/contract/' . date("Y") . '/' . date("m") . '/' . $sFileName;

        $sPath = $_SERVER['DOCUMENT_ROOT'] . '/uploads/contract/' . date("Y") . '/' . date("m");
        if (!is_dir($sPath)) {
            @mkdir($sPath, 0777, true);
        }

        $dstFile = $sPath . '/' . $sFileName;
        if (copy($srcFile, $dstFile)) {
            unlink($srcFile);
            return $sResult;
        } else {
            return '';
        }
    }
}
