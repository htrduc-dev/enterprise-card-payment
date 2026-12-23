<?php
namespace Invoice\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use CardPartner\Model\CardPartnerContractTable;
use Invoice\Form\UpdateExportInvoiceForm;
use Setting\Model\CompanyConfigTable;

class InvoiceContractController extends AbstractActionController
{
    private $companyConfigTable;
    private $cpContractTable;
    
    public function __construct(CompanyConfigTable $companyConfigTable, CardPartnerContractTable $cpContractTable)
    {
        $this->companyConfigTable       = $companyConfigTable;
        $this->cpContractTable          = $cpContractTable;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'keyword'           => $this->params()->fromQuery('keyword'),
            'agency_id'         => $this->params()->fromQuery('agency_id'),
        );
        
        
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $aFilter['agency_id'] = $infoAccount['id'];
            $optionAgency = [
                $infoAccount['id'] => $infoAccount['id'] .' - '. $infoAccount['fullname']
            ];
        }
        else {
            $aFilterOption = array(
                'company_id'        => $this->CurrentAccount()->company_id,
                'province_id'       => $this->CurrentAccount()->province_id,
                'is_sale'           => 1,
            );
            $optionAgency = $this->CommonOption()->optionAgency($aFilterOption);
        }
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $aPaginator = $this->cpContractTable->getListInvoice($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);
        
        
        $oForm = new UpdateExportInvoiceForm();
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aPostData);
            
            if ( $oForm->isValid() && !empty($aPostData['act']) && $aPostData['act'] == 'update-invoice' ) {
                
                if ( isset($aPostData['cp_contract_all']) && $aPostData['cp_contract_all'] == 1 ) {
                    $this->cpContractTable->updateExportInvoiceByAgency($aPostData['agency_followup']);
                }
                else {
                    
                    if ( isset($aPostData['cp_contract']) ) {
                        $aContractId = $aPostData['cp_contract'];
                        if ( count($aContractId) <= $iLimit ) {
                            foreach ( $aPaginator as $item ) {
                                if ( in_array($item->id, $aContractId) ) {
                                    if ( $item->export_invoice == 0 ) {
                                        $this->cpContractTable->update($item->id, ['export_invoice' => 1]);
                                    }
                                }
                                else {
                                    if ( $item->export_invoice == 1 ) {
                                        $this->cpContractTable->update($item->id, ['export_invoice' => 0]);
                                    }
                                }
                            }
                        }
                    }
                    else {
                        foreach ( $aPaginator as $item ) {
                            if ( $item->export_invoice == 1 ) {
                                $this->cpContractTable->update($item->id, ['export_invoice' => 0]);
                            }
                        }
                    }
                    
                }
                
            }
            
            return $this->redirect()->toUrl('/invoice/contract?keyword='. $aFilter['keyword'] .'&agency_id='. $aFilter['agency_id']);
        }
        
        $oForm->get('agency_followup')->setValue($aFilter['agency_id']);
        
        $aFilterCompanyConfig = [
            'company_id'        => $this->CurrentAccount()->company_id,
        ];
        $infoCompanyConfig = $this->companyConfigTable->getDataV3($aFilterCompanyConfig);
        $iNotConfig = (int)$infoCompanyConfig['debt_statement_day'] + (int)$infoCompanyConfig['verify_statement_numday'];
      
        
        return new ViewModel([
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oForm'                     => $oForm,
            'aPaginator'                => $aPaginator,
            'optionAgency'              => $optionAgency,
            'iNotConfig'                => $iNotConfig,
        ]);
    }
}

