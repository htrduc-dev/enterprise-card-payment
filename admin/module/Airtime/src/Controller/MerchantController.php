<?php
namespace Airtime\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Airtime\Model\AirtimeMerchantTable;
use Airtime\Form\TopupForm;
use Airtime\Model\AirtimeTopupTable;
use Setting\Model\MerchantTable;

class MerchantController extends AbstractActionController
{
    private $merchantTable;
    private $atMerchantTable;
    private $atTopupTable;
    
    public function __construct(MerchantTable $merchantTable, AirtimeMerchantTable $atMerchantTable, AirtimeTopupTable $atTopupTable)
    {
        $this->merchantTable        = $merchantTable;
        $this->atMerchantTable      = $atMerchantTable;
        $this->atTopupTable         = $atTopupTable;
    }
    
    public function indexAction()
    {
        //echo "Come here"; exit();
        $aFilter = array(
            'company_id' => $this->CurrentAccount()->company_id
        );
        
        $aResult = $this->atMerchantTable->getList($aFilter);
        
        return new ViewModel([
            'aResult'            => $aResult,
        ]);
    }
    
    public function topupAction()
    {
        $oForm = new TopupForm();
        
        //$oForm
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        
        $optionMerchant = $this->SettingOption()->optionMerchant($aFilterOption);
        $oForm->get('merchant_id')->setValueOptions($optionMerchant);
        
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() ) {
                $aData = $oForm->getData();
                
                $aData['merchant_name']  = $this->processMerchant($aData['merchant_id']);
                
                $aData['company_id']            = $this->CurrentAccount()->company_id;
                $aData['province_id']           = $this->CurrentAccount()->province_id;
                $aData['created_by']            = $this->CurrentAccount()->id;
                $aData['name_creator']          = $this->CurrentAccount()->fullname;
                
                unset($aData['csrf']);
               
                $this->atTopupTable->add($aData);
                
                return $this->redirect()->toUrl('/airtime/merchant/topup-list');
                
            }
        }
        
        return new ViewModel([
            'oForm'                 => $oForm,
        ]);
    }
    
    public function topupListAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'merchant_id'           => $this->params()->fromQuery('merchant_id'),
            'status'                => $this->params()->fromQuery('status', -1),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->atTopupTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionMerchant = $this->SettingOption()->optionMerchant($aFilterOption);
        
        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'oPaginator'            => $oPaginator,
            'optionMerchant'        => $optionMerchant,
            'optionStatus'          => $this->optionLocalStatus(),
        ]);
    }
    
    public function processTopupAction()
    {
        if ($this->getRequest()->isPost()) {
            
            $aPostData = $this->params()->fromPost();
            $iDataId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';
            
            if ($iDataId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'data_id'               => $iDataId,
                );
                
                $infoData = $this->atTopupTable->getDataV2($aFilter);
                
                if ( isset($infoData['status']) && $infoData['status'] == 0 ) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;
                    
                    $aRefundFinish = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'province_id'           => $this->CurrentAccount()->province_id,
                        'topup_id'              => $infoData['id'],
                        'agency_id'             => $this->CurrentAccount()->id,
                        'agency_fullname'       => $this->CurrentAccount()->fullname,
                        'status'                => $iStatus,
                        'note'                  => trim($aPostData['note']),
                    );
                    $this->atTopupTable->finishRefund($aRefundFinish);
                    
                }
            }
            echo $iDataId;
            exit();
        }
    }
    
    protected function processMerchant($iMerchantId)
    {
        $sMerchantName = '';
        $infoAirtimeMerchant = $this->atMerchantTable->getData($iMerchantId);
        if ( !isset($infoAirtimeMerchant->id) ) {
            $infoMerchant   = $this->merchantTable->getData($iMerchantId);
            $sMerchantName  = $infoMerchant->name;
            $aData = array(
                'id'                => $infoMerchant->id,
                'name'              => $infoMerchant->name,
                'merchant_code'     => $infoMerchant->merchant_code,
                'merchant_key'      => $infoMerchant->merchant_key,
                'company_id'        => $infoMerchant->company_id,
                'province_id'       => $infoMerchant->province_id,
                'status'            => $infoMerchant->status,
            );
            $this->atMerchantTable->add($aData);
        }
        else {
            $sMerchantName = $infoAirtimeMerchant->name;
        }
        
        return $sMerchantName;
    }
    
    protected function optionLocalStatus()
    {
        return array(
            '0' => 'Chờ duyệt',
            '1' => 'Đã duyệt',
            '2' => 'Từ chối'
        );
    }
}

