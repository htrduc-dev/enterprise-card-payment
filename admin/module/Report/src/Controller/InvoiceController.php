<?php
namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\CPStatementReport;
use Report\Export\InvoiceExport;

class InvoiceController extends AbstractActionController
{
    
    private $cpStatementReport;
    
    public function __construct(CPStatementReport $cpStatementReport)
    {
        $this->cpStatementReport = $cpStatementReport;
    }
    
    public function indexAction()
    {
        
    }
    
    public function detailStatementAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'province_id'           => $this->params()->fromQuery('province_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'select_partner_name'   => $this->params()->fromQuery('select_partner_name', ''),
            'export_type'           => $this->params()->fromQuery('export_type', -1),
            'export_status'         => $this->params()->fromQuery('export_status', -1),
            'invoice_range'         => $this->params()->fromQuery('invoice_range'),
            'act'                   => $this->params()->fromQuery('act', 0),
        );
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id');
        } 
        else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }
        
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionExportType       = $this->optionExportInvoiceType();
        $optionExportStatus     = $this->optionExportInvoiceStatus();
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->cpStatementReport->getListV3($infoAccount, $aFilter);
            $iTotalRecord = $aResult->count();
            if ( $iTotalRecord <= 10000 ) {
                $aOption = array(
                    'filter'                => $aFilter,
                    'optionProvince'        => $optionProvince,
                    'optionExportType'      => $optionExportType,
                    'optionExportStatus'    => $optionExportStatus,
                );
                
                $oInvoiceExport = new InvoiceExport();
                $oInvoiceExport->detailStatement($aResult, $aOption);
                exit();
            }
            else {
                $aFilter['total_record'] = $iTotalRecord;
            }
        }
        
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cpStatementReport->getListV3($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        
        $optionCardPartner = array();
        if ((int)$aFilter['card_partner_id'] > 0) {
            $iCardPartnerId = (int)$aFilter['card_partner_id'];
            $optionCardPartner[$iCardPartnerId] = $aFilter['select_partner_name'];
        }
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'optionExportType'          => $optionExportType,
            'optionExportStatus'        => $optionExportStatus,
            'optionCardPartner'         => $optionCardPartner,
        ]);
    }
    
    protected function optionExportInvoiceType()
    {
        return [
            '0' => 'Thủ công',
            '1' => 'Tự động'
        ];
    }
    
    protected function optionExportInvoiceStatus()
    {
        return [
            '0' => 'Thủ công',
            '1' => 'Thành công',
            '2' => 'Thất bại',
        ];
    }
}

