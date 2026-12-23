<?php

namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

use Card\Form\CardAddForm;
use Card\Form\CardEditForm;
use Card\Form\CardByStaffAddForm;

use Card\Model\CardInfoTable;
use Card\Model\CompanyConfigTable;
use Card\Model\CardBalanceLogTable;
use Card\Model\CardPayTransTable;
use Card\Model\CardBatchTable;
use Base\Model\PartnerStaffTable;

use Card\Service\CardManager;
use Card\Export\PrepaidExport;
use Base\Model\CardPartnerContractTable;

class PrepaidController extends AbstractActionController
{
    private $aGlobalConfig;
    private $cardInfoTable;
    private $companyConfigTable;
    private $cardBalanceLogTable;
    private $cardPayTransTable;
    private $cardBatchTable;
    private $partnerStaffTable;
    private $cpContractTable;

    private $cardManager;

    private $card_type = 1;

    public function __construct(
        $aGlobalConfig,
        CardInfoTable $cardInfoTable,
        CompanyConfigTable $companyConfigTable,
        CardBalanceLogTable $cardBalanceLogTable,
        CardPayTransTable $cardPayTransTable,
        CardBatchTable $cardBatchTable,
        PartnerStaffTable $partnerStaffTable,
        CardPartnerContractTable $cpContractTable,
        CardManager $cardManager
    ) {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->cardInfoTable            = $cardInfoTable;
        $this->companyConfigTable       = $companyConfigTable;
        $this->cardBalanceLogTable      = $cardBalanceLogTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->cardBatchTable           = $cardBatchTable;
        $this->partnerStaffTable        = $partnerStaffTable;
        $this->cpContractTable          = $cpContractTable;
        $this->cardManager              = $cardManager;
    }

    // -------------------------------------------
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_type'             => $this->card_type,
            'department_id'         => $this->params()->fromQuery('department_id', 0),
            'card_number'           => $this->params()->fromQuery('card_number', ''),
            'mobile'                => $this->params()->fromQuery('mobile', ''),
            'card_name'             => $this->params()->fromQuery('card_name', ''),
            'from-date'             => $this->params()->fromQuery('from-date', ''),
            'to-date'               => $this->params()->fromQuery('to-date', ''),
            'search'                => $this->params()->fromQuery('search', ''),
            'excel'                 => $this->params()->fromQuery('excel', ''),
        );


        if ($aFilter['excel'] == 'excel') {

            $aResult = $this->cardInfoTable->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
            );
            $oCardTransExport = new PrepaidExport();
            $oCardTransExport->export($aResult, $aOption);

            exit();
        }
        else {
            $iLimit = 20;
            $iPage = (int)$this->params()->fromQuery('page', 1);
            $iOffset = ($iPage - 1) * $iLimit;

            $oPaginator = $this->cardInfoTable->getList($infoAccount, $aFilter);
            $oPaginator->setCurrentPageNumber($iPage);
            $oPaginator->setItemCountPerPage($iLimit);

            $optionStatus       = $this->CommonOption()->optionCardStatus();

            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'partner_id'        => $this->CurrentAccount()->id,
            );
            $optionPartnerDepartment = $this->PartnerDepartmentOption()->optionPartnerDepartmentFull($aFilterOption);


            // Render the view template
            return new ViewModel([
                'aFilter'                       => $aFilter,
                'iOffset'                       => $iOffset,
                'oPaginator'                    => $oPaginator,
                'optionStatus'                  => $optionStatus,
                'optionPartnerDepartment'   => $optionPartnerDepartment,

            ]);
        }
    }

    public function addAction()
    {
        $iStaffId = $this->params()->fromQuery('staff_id', 0);
        
        //=== Kiem tra HĐ ====================================
        $bolContract = true;
        $sMessage = '';
        $aFilterContract = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'card_partner_id'       => $this->CurrentAccount()->id,
            'code'                  => $this->CurrentAccount()->contract_code_prepaid,
            'card_type'             => $this->card_type
        );
        $infoContract = $this->cpContractTable->getDataByCode($aFilterContract);
        if ( isset($infoContract->id) ) {
            if ( $infoContract->active_status != 1 ) {
                $bolContract = false;
                $sMessage = 'Doanh nghiệp không được tạo thẻ. Hợp đồng thẻ trả trước đang chờ duyệt';
            }
            else {
                if ( $infoContract->unblock_status != 1 ) {
                    $bolContract = false;
                    $sMessage = 'Doanh nghiệp không được tạo thẻ. Hợp đồng thẻ trả trước đang tạm khóa hoặc đã hủy';
                }
            }
        }
        else {
            $bolContract = false;
            $sMessage = 'Doanh nghiệp không được tạo thẻ. Không tìm thấy thông tin hợp đồng thẻ trả trước';
        }
        if ( $bolContract == false ) {
            $this->flashMessenger()->addErrorMessage($sMessage);
            if ($iStaffId > 0) {
                return $this->redirect()->toRoute('base/partner-staff');
            }
            else {
                return $this->redirect()->toRoute('card/prepaid');
            }
        }
       
        //=== Tạo cho nhân viên ====================================
        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->CurrentAccount()->id,
            'card_type'             => $this->card_type,
        );

        if ($iStaffId == 0) {
            $oForm = new CardAddForm($this->cardInfoTable, $aFilter);
        } 
        else {
            $oForm = new CardByStaffAddForm($this->cardInfoTable, $aFilter);
        }

        $optionCardClass = $this->CommonOption()->optionCardClass();
        $oForm->get('card_class')->setValueOptions($optionCardClass);

        // === lấy thông tin default =========================================
        $aFilterStaff = array(
            'company_id'                => $this->CurrentAccount()->company_id,
            'province_id'               => $this->CurrentAccount()->province_id,
            'partner_id'                => $this->CurrentAccount()->id,
            'id'                        => $iStaffId
        );
        $infoPartnerStaff = $this->partnerStaffTable->getDataV2($aFilterStaff);
        if ( !isset($infoPartnerStaff['id'])  ) {
            $bolContract = false;
            $sMessage = 'Không tìm thấy thông tin nhân viên';
        }
        elseif ( $infoPartnerStaff['status'] == 0 ) {
            $bolContract = false;
            $sMessage = 'Nhân viên không còn có hiệu lực trên hệ thống.';
        }
        
        
        if ( isset($infoPartnerStaff['id']) ) {
            $oForm->get('card_name')->setValue($infoPartnerStaff['name']);
            $oForm->get('mobile')->setValue($infoPartnerStaff['mobile']);
        }
        // ---------------------------------------------------------

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $aData['company_id']                = $this->CurrentAccount()->company_id;
                $aData['province_id']               = $this->CurrentAccount()->province_id;
                $aData['card_partner_id']           = $this->CurrentAccount()->id;
                $aData['agency_id']                 = (int)$this->CurrentAccount()->agency_followup;
                $aData['card_type']                 = $this->card_type;
                $aData['prepaid_type']              = 1;
                $aData['active_status']             = 0;
                $aData['source']                    = 1;
                $aData['customer_name']             = $this->CurrentAccount()->name;
                $aData['customer_code']             = $this->CurrentAccount()->customer_code;
                $aData['address']                   = $this->CurrentAccount()->address;
                $aData['card_name']                 = $this->utf8ConvertPHP($aData['card_name']);
                $aData['contract_code']             = $infoContract->code;

                
                // === lo the ======================================================
                $aFilterBatch = array(
                    'company_id'                => $this->CurrentAccount()->company_id,
                    'province_id'               => $this->CurrentAccount()->province_id,
                    'card_partner_id'           => $this->CurrentAccount()->id,
                    'card_type'                 => $this->card_type,
                );
                $infoCardBatch = $this->cardBatchTable->getDataIsPortal($aFilterBatch);
                if ( !isset($infoCardBatch['id']) ) {
                    
                    $sContractCode = $this->CurrentAccount()->contract_code_prepaid;
                    $sBatchName = $sContractCode ." - Lô portal thẻ trả trước";
                    
                    $aBatchData = array(
                        'company_id'        => $this->CurrentAccount()->company_id,
                        'province_id'       => $this->CurrentAccount()->province_id,
                        'card_partner_id'   => $this->CurrentAccount()->id,
                        'name'              => $sBatchName,
                        'code'              => $sContractCode,
                        'issue_number'      => 1,
                        'card_type'         => $this->card_type,
                        'active_status'     => 1,
                        'portal'            => 1,
                    );
                    $iCardBatchTable = $this->cardBatchTable->add($aBatchData);
                    $aData['card_batch_id']   = $iCardBatchTable;
                } 
                else {
                    $updBatchData = array(
                        'issue_number'      => $infoCardBatch->issue_number + 1,
                    );
                    $this->cardBatchTable->update($infoCardBatch->id, $updBatchData);
                    $aData['card_batch_id']   = $infoCardBatch->id;
                }
                // -------------------------------------------

                

                //-- Get number card ----------------
                $aFilterCardBank = array(
                    'company_id'        => $this->CurrentAccount()->company_id,
                    'card_partner_id'   => $this->CurrentAccount()->id,
                    'card_type'         => $this->card_type,
                );
                $infoCardBank = $this->cardInfoTable->getDataCardBank($aFilterCardBank);

                if (!empty($infoCardBank['card_token'])) {
                    $aData['card_prefix']   = $infoCardBank['card_prefix'];
                    $aData['card_suffix']   = $infoCardBank['card_suffix'];
                    $aData['card_token']    = $infoCardBank['card_token'];
                    $aData['card_number']   = $infoCardBank['card_prefix'] . '***' . $aData['card_suffix'];
                }

                // ---------staff_id, department_id, source -----------
                if ( isset($infoPartnerStaff['id']) ) {
                    $aData['staff_id']          = $infoPartnerStaff->id;
                    $aData['department_id']     = $infoPartnerStaff->department_id;
                } 
                else {
                    $aData['staff_id']          = 0;
                    $aData['department_id']     = 0;
                }
                
                // ------------------------------------------

                // $issued_date = new \DateTime($aData['issued_date']);
                // $date = $issued_date->modify('+5 year');
                // $expiry_date = $date->format('Y-m-t');
                // $aData['expiry_date'] = $expiry_date;

                
               

                unset($aData['csrf']);

                $aData['card_id'] = $this->cardInfoTable->add($aData);
                if ((int)$aData['card_id'] > 0) {
                    $sUrlQR = $this->cardManager->generateQRCode($aData, $this->aGlobalConfig['img_static']);
                    if (!empty($sUrlQR)) {
                        $this->cardInfoTable->update($aData['card_id'], ['qr_url' => $sUrlQR]);
                    }
                    
                    $aDataUpdate = array(
                        'company_id'            => $aData['company_id'],
                        'card_partner_id'       => $aData['card_partner_id'],
                        'card_batch_id'         => 0,
                        'card_type'             => $this->card_type
                    );
                    $this->cardInfoTable->updateNumberCard($aDataUpdate);
                }
                $this->flashMessenger()->addSuccessMessage('Bạn đã thêm thông tin Thẻ trả trước thành công.');
                if ( $iStaffId == 0 ) {
                    return $this->redirect()->toRoute('card/prepaid');
                } 
                else {
                    return $this->redirect()->toRoute('base/partner-staff');
                }
            }
        }
        return new ViewModel([
            'oForm' => $oForm,
            'staff_id' => $iStaffId,
        ]);
    }

    function utf8ConvertPHP($str)
    {
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", 'a', $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", 'e', $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", 'i', $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", 'o', $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", 'u', $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", 'y', $str);
        $str = preg_replace("/(đ)/", 'd', $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", 'A', $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", 'E', $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", 'I', $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", 'O', $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", 'U', $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", 'Y', $str);
        $str = preg_replace("/(Đ)/", 'D', $str);
        //$str = str_replace(" ", "-", str_replace("&*#39;","",$str));
        return $str;
    }

    public function editAction()
    {
        $id = $this->params()->fromQuery('id');
        $aFilterInfo = array(
            'company_id'                => $this->CurrentAccount()->company_id,
            'province_id'               => $this->CurrentAccount()->province_id,
            'card_partner_id'           => $this->CurrentAccount()->id,
            'id'                        => $id,
            'card_type'                 => $this->card_type,
        );
        $infoData = $this->cardInfoTable->getDataV2($aFilterInfo);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('card/prepaid');
            exit();
        }

        $oForm = new CardEditForm($this->cardInfoTable, $infoData);

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                unset($aData['csrf']);

                // ---------staff_id, department_id, source -----------
                $mobile = $aData['mobile'];
                if ($mobile != '') {

                    $aFilterStaff = array(
                        'company_id'                => $this->CurrentAccount()->company_id,
                        'province_id'               => $this->CurrentAccount()->province_id,
                        'partner_id'                => $this->CurrentAccount()->id,
                        'mobile'                    => $mobile

                    );
                    $partnerStaff = $this->partnerStaffTable->getDataByMobile($aFilterStaff);
                    if (isset($partnerStaff)) {
                        $aData['staff_id']          = $partnerStaff->id;
                        $aData['department_id']     = $partnerStaff->department_id;
                    } else {
                        $aData['staff_id']          = 0;
                        $aData['department_id']     = 0;
                    }
                } else {
                    $aData['staff_id']          = 0;
                    $aData['department_id']     = 0;
                }
                $aData['source']            = 1;
                // -----------------------end ---------------------

                // echo "<pre>";
                // print_r($aData);
                // echo "</pre>";
                // exit();

                $aData['card_name']  = $this->utf8ConvertPHP($aData['card_name']);

                $this->cardInfoTable->update($id, $aData);

                $this->flashMessenger()->addSuccessMessage('Bạn đã sửa thông tin Thẻ trả trước thành công.');
                return $this->redirect()->toRoute('card/prepaid');
            }
        }

        $oForm->bind($infoData);

        if ($infoData->active_status != 0) {
            $oForm->get('mobile')->setAttribute('readonly', 'readonly');
        }

        return new ViewModel([
            'oForm' => $oForm,
            'infoData' => $infoData,
        ]);
    }

    public function updateExpiryAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData      = $oRequest->getPost()->toArray();
            $id         = $aData['card_id'];

            $aFilterData = array(
                'company_id'                => $this->CurrentAccount()->company_id,
                'province_id'               => $this->CurrentAccount()->province_id,
                'card_partner_id'           => $this->CurrentAccount()->id,
                'id'                        => $id,
            );
            $infoData = $this->cardInfoTable->getDataV2($aFilterData);

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            // ------------------------------------------------------------
            $objDateTime_card_expiry = new \DateTime($aData['card_expiry']);
            $objDateTime = new \DateTime('NOW');
            $objDateTime_expiry_date = new \DateTime($infoData['expiry_date']);

            if ($objDateTime_card_expiry < $objDateTime || $objDateTime_card_expiry < $objDateTime_expiry_date) {
                echo 2;
                exit();
            }
            // ------------------------------------------------------------
            if ($infoData['active_status'] == 0) {
                echo 0;
                exit();
            }
            // ------------------------------------------------------------
            if ($infoData['unblock_status'] == 0) {
                echo 10;
                exit();
            }
            // ------------------------------------------------------------
            if ($infoData['unblock_status'] == 2) {
                echo 12;
                exit();
            }
            // ------------------------------------------------------------

            $updateData['expiry_date'] = $aData['card_expiry'];

            // echo "<pre>";
            // print_r($updateData);
            // echo "</pre>";
            // exit();

            $this->cardInfoTable->update($id, $updateData);

            echo 1;
            exit();
        }
        echo -1;
        exit();
    }

    public function updateBlockAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData      = $oRequest->getPost()->toArray();
            $id         = $aData['card_id'];

            $aFilterData = array(
                'company_id'                => $this->CurrentAccount()->company_id,
                'province_id'               => $this->CurrentAccount()->province_id,
                'card_partner_id'           => $this->CurrentAccount()->id,
                'id'                        => $id,
            );
            $infoData = $this->cardInfoTable->getDataV2($aFilterData);

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            // ------------------------------------------------------------
            if ($infoData['active_status'] == 0) {
                echo 0;
                exit();
            }
            // ------------------------------------------------------------
            if ($infoData['unblock_status'] == 2) {
                echo 12;
                exit();
            }
            // ------------------------------------------------------------

            if ($infoData->unblock_status == 1) {
                $updateData = array('unblock_status' => 0);
            } elseif ($infoData->unblock_status == 0) {
                $updateData = array('unblock_status' => 1);
            }

            // echo "<pre>";
            // print_r($aData);
            // echo "</pre>";
            // exit();

            $this->cardInfoTable->update($id, $updateData);

            echo 1;
            exit();
        }
        echo -1;
        exit();
    }

    public function updatePinAction()
    {
        $oRequest = $this->getRequest();
        if ($oRequest->isPost()) {
            $aData      = $oRequest->getPost()->toArray();
            $id         = $aData['card_id'];
            $sCardPin   = trim($aData['card_pin']);
            if ($id > 0 && !empty($sCardPin)) {

                $aFilterData = array(
                    'company_id'                => $this->CurrentAccount()->company_id,
                    'province_id'               => $this->CurrentAccount()->province_id,
                    'card_partner_id'           => $this->CurrentAccount()->id,
                    'id'                        => $id,
                );
                $infoData = $this->cardInfoTable->getDataV2($aFilterData);

                if (!isset($infoData['id'])) {
                    echo -1;
                    exit();
                }

                $sCardPinHash = $this->cardManager->createPin($sCardPin);
                $aDataUpdate = array(
                    'card_pin' => $sCardPinHash
                );
                $this->cardInfoTable->update($id, $aDataUpdate);

                echo 1;
                exit();
            }
        }
        echo -1;
        exit();
    }

    public function releasedAction()
    {
        $id = $this->params()->fromQuery('card_id');

        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->CurrentAccount()->id,
            'id'                    => $id,
        );

        $infoData = $this->cardInfoTable->getDataV2($aFilter);
        if (!isset($infoData['id'])) {
            echo -1;
            exit();
        }

        $sTemplate = '';
        $aFilterCompanyConfig = array(
            'company_id'            => $this->CurrentAccount()->company_id,
        );
        $infoCompanyConfig = $this->companyConfigTable->getDataV3($aFilterCompanyConfig);
        if (!empty($infoCompanyConfig['card_prepaid_template'])) {
            // $sTemplate = '/uploads' . $infoCompanyConfig['card_prepaid_template'];

            $aConfig = $this->aGlobalConfig['img_static'];
            $sTemplate = $aConfig['url'] . $infoCompanyConfig['card_prepaid_template'];
        }

        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoData'          => $infoData,
            'sTemplate'         => $sTemplate,
            'cardManager'       => $this->cardManager,
        ));
        // $viewModel->setTerminal(true);
        return $viewModel;
    }

    public function updateBalanceAction()
    {
        $infoAccount = $this->CurrentAccount();
        if ($this->getRequest()->isPost()) {

            echo 1;
            exit();

            $aPostData = $this->params()->fromPost();
            $id = isset($aPostData['card_id']) ? (int)$aPostData['card_id'] : 0;

            if ($id > 0) {

                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'card_partner_id'       => $this->CurrentAccount()->id,
                    'idF'               => $id,
                );
                $infoData = $this->cardInfoTable->getDataV2($aFilter);

                if (isset($infoData['id'])) {
                    $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
                    $aDataUpdate = array(
                        'balance' => $oFilterNumber->filter($aPostData['balance']),
                    );
                    $this->cardInfoTable->update($id, $aDataUpdate);
                    echo $id;
                }
            }

            exit();
        }

        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->CurrentAccount()->id,

            'card_type'                 => $this->card_type,
            'card_number'               => $this->params()->fromQuery('card_number'),
            'card_name'                 => $this->params()->fromQuery('card_name'),
        );

        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardInfoTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        // Render the view template
        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
        ]);
    }

    public function cardBalanceLogAction()
    {
        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->CurrentAccount()->id,

            'card_type'             => $this->card_type,
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );

        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardBalanceLogTable->getList($aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        // Render the view template
        return new ViewModel([
            'aFilter'                       => $aFilter,
            'iOffset'                       => $iOffset,
            'oPaginator'                    => $oPaginator
        ]);
    }

    public function cardPayTransAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'card_partner_id'       => $this->CurrentAccount()->id,

            'card_type'             => $this->card_type,
            'trans_id'              => $this->params()->fromQuery('trans_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'department_id'         => $this->params()->fromQuery('department_id'),
            'staff_id'              => $this->params()->fromQuery('staff_id'),

            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int) $this->params()->fromQuery('act', 0),
        );

        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );

        $optionPartnerDepartment    = $this->PartnerDepartmentOption()->optionPartnerDepartment($aFilterOption);
        $optionPartnerStaff         = $this->PartnerStaffOption()->optionPartnerStaff($aFilterOption);
        $optionProvince         = $this->optionProvince($aFilter);

        if ($aFilter['act'] == 2) {
            // $query = $this->entityManager->getRepository(CardPayTrans::class)->logTrans($aFilter);
            // $aResult = $query->getResult();

            // $aOption = array();

            // $oPostpaidReport = new PostpaidReport();
            // $oPostpaidReport->logReport($aResult, $aOption);
            // exit();
        }

        $iLimit = 20;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        $oPaginator = $this->cardPayTransTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        // Render the view template
        return new ViewModel([
            'aFilter'                       => $aFilter,
            'iOffset'                       => $iOffset,
            'oPaginator'                    => $oPaginator,
            'optionPartnerDepartment'       => $optionPartnerDepartment,
            'optionPartnerStaff'            => $optionPartnerStaff,
            'optionProvince'                => $optionProvince,
        ]);
    }

    public function optionProvince($aFilter)
    {
        $aResult = [];

        $aData = $this->cardPayTransTable->getOptionProvince($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }

        return $aResult;
    }

    public function logViewAction()
    {

        if ($this->getRequest()->isPost()) {


            $aPostData = $this->params()->fromPost();

            $trans_id = isset($aPostData['trans_id']) ? (int)$aPostData['trans_id'] : 0;

            $aFilter = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'province_id'           => $this->CurrentAccount()->province_id,
                'card_partner_id'       => $this->CurrentAccount()->id,

                'card_type'             => $this->card_type,
                'trans_id'              => $trans_id,
            );

            // echo "<pre>";
            // print_r($aFilter);
            // echo "</pre>";
            // exit();

            $infoData = $this->cardPayTransTable->getDataV2($aFilter);

            if (!isset($infoData['id'])) {
                echo -1;
                exit();
            }

            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'partner_id'        => $this->CurrentAccount()->id,
            );
            $optionPartnerDepartment    = $this->PartnerDepartmentOption()->optionPartnerDepartment($aFilterOption);

            // echo "<pre>";
            // print_r($infoData);
            // echo "</pre>";
            // exit();

            $viewModel = new ViewModel();
            $viewModel->setVariables(array(
                'infoData'                                  => $infoData,
                'optionPartnerDepartment'                   => $optionPartnerDepartment,
            ));
            $viewModel->setTerminal(true);
            return $viewModel;
        }
        exit();
    }

    public function logMapAction()
    {

        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $trans_id = isset($aPostData['trans_id']) ? (int)$aPostData['trans_id'] : 0;

            $url = getenv('TAXI_API_BASE_URL') . '/vv4/internal/request/info';
            $data = array(
                'request_id'          => $trans_id,
            );

            // use key 'http' even if you send the request to https://...
            $options = array(
                'http' => array(
                    'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                    'method' => 'POST',
                    'content' => http_build_query($data),
                ),
            );

            $context = stream_context_create($options);
            $reponse = file_get_contents($url, false, $context);
            echo $reponse;
        }
        exit();
    }
    // -------------------------------------------

}
