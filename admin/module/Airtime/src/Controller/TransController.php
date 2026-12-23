<?php
namespace Airtime\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Airtime\Model\AirtimeMerchantTable;
use Airtime\Model\AirtimeTransTable;

class TransController extends AbstractActionController
{
    private $atMerchantTable;
    private $atTransTable;
    
    public function __construct(AirtimeMerchantTable $atMerchantTable, AirtimeTransTable $atTransTable)
    {
        $this->atMerchantTable      = $atMerchantTable;
        $this->atTransTable         = $atTransTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'merchant_id'           => $this->params()->fromQuery('merchant_id'),
            'status'                => $this->params()->fromQuery('status', -1),
            'from-date'             => $this->params()->fromQuery('from-date', date('d-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->atTransTable->getList($infoAccount, $aFilter);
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
    
    protected function optionLocalStatus()
    {
        return array(
            '0' => 'Khởi tạo',
            '1' => 'Thành công',
            '2' => 'Thất bại'
        );
    }
}

