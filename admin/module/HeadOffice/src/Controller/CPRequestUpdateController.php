<?php
namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use HeadOffice\Model\HOCPReqUpdTable;
use Laminas\View\Model\ViewModel;

class CPRequestUpdateController extends AbstractActionController
{
    private $hoCPReqUpdTable;
    
    public function __construct(HOCPReqUpdTable $hoCPReqUpdTable)
    {
        $this->hoCPReqUpdTable     = $hoCPReqUpdTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'               => $this->params()->fromQuery('province_id', 0),
            'card_partner_id'           => $this->params()->fromQuery('card_partner_id', 0),
            'customer_name'             => $this->params()->fromQuery('customer_name'),
            'customer_code'             => $this->params()->fromQuery('customer_code'),
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->hoCPReqUpdTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionPartnerGroup     = $this->CardPartnerOption()->optionPartnerGroup();
        $optionStatus           = $this->optionLocalStatus();
        $optionProvince         = $this->CommonOption()->optionProvince();
        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $sSelectName = isset($_GET['select_partner_name']) ? trim($_GET['select_partner_name']) : '';
            $optionCardPartner[$iCardPartnerId] = $sSelectName;
        }
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionProvince'            => $optionProvince,
            'optionPartnerGroup'        => $optionPartnerGroup,
            'optionStatus'              => $optionStatus,
            'optionCardPartner'         => $optionCardPartner,
        ]);
    }
    
    protected function optionLocalStatus()
    {
        return [
            '0' => 'Khởi tạo',
            '1' => 'Đã duyệt',
            '2' => 'Từ chối',
        ];
    }
}

