<?php

namespace Voucher\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Voucher\Model\VoucherTable;
use Voucher\Form\VoucherForm;
use Voucher\Model\VoucherCampaignTable;
use Application\Model\CompanyTable;
use Voucher\Service\VoucherManager;
use Voucher\Model\VoucherTransTable;
use Voucher\Model\VoucherBankTable;
use Setting\Model\CompanyConfigTable;

class VoucherController extends AbstractActionController
{
    private $aGlobalConfig;
    private $voucherTable;
    private $voucherTransTable;
    private $voucherCampaignTable;
    private $companyTable;
    private $companyConfigTable;
    private $voucherManager;
    private $voucherBankTable;


    public function __construct($aGlobalConfig, VoucherTable $voucherTable, VoucherTransTable $voucherTransTable, VoucherCampaignTable $voucherCampaignTable, CompanyTable $companyTable, CompanyConfigTable $companyConfigTable, VoucherManager $voucherManager, VoucherBankTable $voucherBankTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->voucherTable             = $voucherTable;
        $this->voucherTransTable        = $voucherTransTable;
        $this->voucherCampaignTable     = $voucherCampaignTable;
        $this->companyTable             = $companyTable;
        $this->companyConfigTable       = $companyConfigTable;
        $this->voucherManager           = $voucherManager;
        $this->voucherBankTable         = $voucherBankTable;
    }

    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'campaign_id'           => $this->params()->fromQuery('campaign_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'is_used'               => $this->params()->fromQuery('is_used', -1),
            'status'                => $this->params()->fromQuery('status', -1),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
        );


        $optionUsed                 = $this->VoucherOption()->optionUsed();
        $optionStatusVoucher        = $this->VoucherOption()->optionStatusVoucher();

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);


        $optionCampaign = array();
        if ((int)$aFilter['campaign_id'] > 0) {
            $infoCampaign = $this->voucherCampaignTable->getData($aFilter['campaign_id']);
            if (isset($infoCampaign['id'])) {
                $optionCampaign = array(
                    $infoCampaign['id'] => $infoCampaign['name']
                );
            }
        }

        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionCampaign'            => $optionCampaign,
            'optionUsed'                => $optionUsed,
            'optionStatusVoucher'       => $optionStatusVoucher,
        ]);
    }

    public function addAction()
    {
        $oForm = new VoucherForm();

        if ($this->getRequest()->isPost()) {
            $aPostData = $this->params()->fromPost();
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $iCompanyId     = $this->CurrentAccount()->company_id;
                $iProvinceId    = $this->CurrentAccount()->province_id;

                $aDataCampaign = array(
                    'company_id'        => $iCompanyId,
                    'province_id'       => $iProvinceId,
                    'name'              => $aData['campaign_name'],
                    'voucher_price'     => $aData['balance'],
                    'number_voucher'    => $aData['number'],
                    'status'            => 0,
                    'agency_id'         => $this->CurrentAccount()->id
                );
                $iVoucherCampaignId = $this->voucherCampaignTable->add($aDataCampaign);

                $infoCompany = $this->companyTable->getData($iCompanyId);
                $iCategoryId = isset($infoCompany['category_id']) ? (int)$infoCompany['category_id'] : 0;

                $aInsertData = array(
                    'agency_id'         => $this->CurrentAccount()->id,
                    'company_id'        => $iCompanyId,
                    'province_id'       => $iProvinceId,
                    'balance'           => $aData['balance'],
                    'start_date'        => $aData['start_date'],
                    'end_date'          => $aData['end_date'],
                    'campaign_id'       => $iVoucherCampaignId,
                    'category_id'       => $iCategoryId,
                    'status'            => 0,
                );

                for ($i = 0; $i < $aData['number']; $i++) {
                    $infoVoucherBank = $this->voucherTable->getDataBank($aInsertData);
                    if (!empty($infoVoucherBank['voucher_token'])) {
                        $aInsertData['card_prefix']     = $infoVoucherBank['voucher_prefix'];
                        $aInsertData['card_suffix']     = $infoVoucherBank['voucher_suffix'];
                        $aInsertData['card_token']      = $infoVoucherBank['voucher_token'];
                        $aInsertData['card_number']     = $infoVoucherBank['voucher_number'];

                        $aInsertData['voucher_id'] = $this->voucherTable->add($aInsertData);

                        if ((int)$aInsertData['voucher_id'] > 0) {
                            $sUrlQR = $this->voucherManager->createQR($aInsertData, $this->aGlobalConfig['img_static']);
                            if (!empty($sUrlQR)) {
                                $this->voucherTable->update($aInsertData['voucher_id'], ['qr_url' => $sUrlQR]);
                            }
                        }
                    }
                }

                return $this->redirect()->toRoute('voucher');
            }
        }


        $aFilterOption = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'agency_id'             => $this->CurrentAccount()->id,
        );
        $optionCampaign = $this->VoucherOption()->optionVoucherCampaign($aFilterOption);
        $iNumber = count($optionCampaign) + 1;
        $sCampaignName = 'Phát hành lần ' . $iNumber;
        $oForm->get('campaign_name')->setValue($sCampaignName);


        return new ViewModel(array(
            'oForm' => $oForm,
        ));
    }

    public function releasedAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'campaign_id'           => (int)$this->params()->fromQuery('campaign_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
        );

        $aFilterOption = array(
            'company_id'            => $this->CurrentAccount()->company_id,
            'province_id'           => $this->CurrentAccount()->province_id,
            'agency_id'             => $this->CurrentAccount()->id,
            'status'                => 1,
        );
        $optionCampaign = $this->VoucherOption()->optionVoucherCampaign($aFilterOption);
        if (!array_key_exists($aFilter['campaign_id'], $optionCampaign)) {
            if (count($optionCampaign) > 0) {
                foreach ($optionCampaign as $id => $val) {
                    $aFilter['campaign_id'] = $id;
                    break;
                }
            }
        }

        $aData = $this->voucherTable->getReleased($infoAccount, $aFilter);
        $aResult = array();
        foreach ($aData as $index => $item) {
            $item['series'] = $this->voucherManager->decrypt($item['card_token']);
            $aResult[$index] = $item;
        }
        $sVoucherTemplate = '';
        $aFilterCompanyConfig = array(
            'company_id'            => $this->CurrentAccount()->company_id,
        );
        $infoCompanyConfig = $this->companyConfigTable->getDataV3($aFilterCompanyConfig);
        if (!empty($infoCompanyConfig['voucher_template'])) {
            $sVoucherTemplate = '/uploads' . $infoCompanyConfig['voucher_template'];
        }

        return new ViewModel([
            'aFilter'               => $aFilter,
            'aResult'               => $aResult,
            'optionCampaign'        => $optionCampaign,
            'sVoucherTemplate'      => $sVoucherTemplate,
        ]);
    }

    public function lockAction()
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

            $id   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'voucher_id'            => $id,
                );

                $infoData = $this->voucherTable->getDataV2($aFilter);
                if (isset($infoData['unblock_voucher']) && $infoData['unblock_voucher'] == 1) {
                    $aDataUpdate = array(
                        'unblock_voucher' => 0
                    );
                    $this->voucherTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'voucher_id'            => $id,
                        'action_type'           => 2,
                        'created_by'            => $this->CurrentAccount()->id,
                        'notes'                 => trim($aPostData['notes'])
                    );
                    $this->voucherTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }
    }


    public function openAction()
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

            $id   = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;

            if ($id > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'voucher_id'            => $id,
                );

                $infoData = $this->voucherTable->getDataV2($aFilter);
                if (isset($infoData['unblock_voucher']) && $infoData['unblock_voucher'] == 0) {
                    $aDataUpdate = array(
                        'unblock_voucher' => 1
                    );
                    $this->voucherTable->update($id, $aDataUpdate);

                    $aLogData = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'voucher_id'            => $id,
                        'action_type'           => 1,
                        'created_by'            => $this->CurrentAccount()->id,
                    );
                    $this->voucherTable->addLogAction($aLogData);
                }
            }
            echo $id;
            exit();
        }
    }


    public function transAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'trans_id'              => $this->params()->fromQuery('trans_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
            'taxi_code'             => $this->params()->fromQuery('taxi_code'),
            'driver_code'           => $this->params()->fromQuery('driver_code'),
            'driver_phone'          => $this->params()->fromQuery('driver_phone'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );

        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->voucherTransTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);


        $iTotalAmount = 0;
        return new ViewModel([
            'iOffset'             => $iOffset,
            'oPaginator'          => $oPaginator,
            'aFilter'             => $aFilter,
            'iTotalAmount'        => $iTotalAmount,
        ]);
    }
}