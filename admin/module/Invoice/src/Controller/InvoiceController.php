<?php
namespace Invoice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Invoice\Model\InvoiceTable;
use Laminas\Http\Client;

class InvoiceController extends AbstractActionController
{
    private $invoiceTable;
    
    public function __construct(InvoiceTable $invoiceTable)
    {
        $this->invoiceTable             = $invoiceTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id'),
            'select_partner_name'       => $this->params()->fromQuery('select_partner_name', ''),
            'agency_id'                 => $this->params()->fromQuery('agency_id'),
            'from-date'                 => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'                   => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->invoiceTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        
        $optionStatus       = $this->optionLocalStatus();
        $optionProvince     = $this->CommonOption()->optionProvince();
        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        $optionAgency = array();
        if ((int)$aFilter['agency_id'] > 0) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if (isset($infoAgency['id'])) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionStatus'              => $optionStatus,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
            'optionProvince'            => $optionProvince,
        ]);
    }
    
    protected function optionLocalStatus()
    {
        return [
            '0' => 'Thất bại',
            '1' => 'Thành công'
        ];
    }
}

