<?php
namespace HeadOffice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use HeadOffice\Model\HOCPRegisterTable;
use Laminas\View\Model\ViewModel;

class CPRegisterInfoController extends AbstractActionController
{
    private $hoCPRegisterTable;
    
    public function __construct(HOCPRegisterTable $hoCPRegisterTable)
    {
        $this->hoCPRegisterTable      = $hoCPRegisterTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'       => $this->params()->fromQuery('province_id', 0),
            'name'              => $this->params()->fromQuery('name'),
            'status'            => (int)$this->params()->fromQuery('status', -1),
        );
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->hoCPRegisterTable->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        $optionProvince = $this->CommonOption()->optionProvince();
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'aPaginator'                => $aPaginator,
            'optionProvince'            => $optionProvince,
            'optionStatus'              => $this->optionLocalStatus(),
        ]);
    }
    
    protected function optionLocalStatus()
    {
        return array(
            '0' => 'Chưa xử lý',
            '1' => 'Đã liên hệ khách hàng & xử lý'
        );
    }
}

