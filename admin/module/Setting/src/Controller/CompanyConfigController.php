<?php

namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Setting\Model\CompanyConfigTable;
use Setting\Form\CompanyConfigForm;
use Application\Service\FtpClient;


class CompanyConfigController extends AbstractActionController
{
    private $aGlobalConfig;
    private $companyConfigTable;

    public function __construct($aGlobalConfig, CompanyConfigTable $companyConfigTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->companyConfigTable       = $companyConfigTable;
    }

    public function indexAction()
    {
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id
        );

        $aResult = $this->companyConfigTable->getList($aFilter);

        return new ViewModel([
            'aResult'            => $aResult,
        ]);
    }

    public function editAction()
    {
        $id = (int)$this->params()->fromQuery('id');

        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id,
            'company_config_id' => $id
        );
        $infoData = $this->companyConfigTable->getDataV2($aFilter);
        if (!isset($infoData['id'])) {
            return $this->redirect()->toRoute('setting/company-config');
            exit();
        }

        $oForm = new CompanyConfigForm();

        $optionDayStatement = $this->optionDayStatement();
        $oForm->get('debt_statement_day')->setValueOptions($optionDayStatement);

        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );
            $oForm->setData($aPostData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();

                $aConfig = $this->aGlobalConfig['img_static'];

                if (!empty($aData['card_postpaid_template']['tmp_name'])) {
                    $srcFile = $aData['card_postpaid_template']['tmp_name'];
                    $aData['card_postpaid_template'] = $this->CommonFunction()->copyImage($aConfig, $srcFile);
                } else {
                    unset($aData['card_postpaid_template']);
                }

                if (!empty($aData['card_prepaid_template']['tmp_name'])) {
                    $srcFile = $aData['card_prepaid_template']['tmp_name'];
                    $aData['card_prepaid_template'] = $this->CommonFunction()->copyImage($aConfig, $srcFile);
                } else {
                    unset($aData['card_prepaid_template']);
                }

                if (!empty($aData['voucher_template']['tmp_name'])) {
                    $srcFile = $aData['voucher_template']['tmp_name'];
                    $aData['voucher_template'] = $this->CommonFunction()->copyImageForVoucher($aConfig, $srcFile);
                } else {
                    unset($aData['voucher_template']);
                }

                $aData['modified_at'] = date('Y-m-d H:i:s');
                $aData['modified_by'] = $this->CurrentAccount()->id;

                unset($aData['csrf']);
                $this->companyConfigTable->update($id, $aData);

                return $this->redirect()->toRoute('setting/company-config');
            }
        }

        $oForm->bind($infoData);
        return new ViewModel([
            'oForm'                 => $oForm,
            'infoData'              => $infoData,
        ]);
    }

    protected function optionDayStatement()
    {
        $aResult = [];
        for ($i = 1; $i < 31; $i++) {
            $aResult[$i] = $i;
        }
        $aResult[31] = "Ngày cuối tháng";

        return $aResult;
    }
}