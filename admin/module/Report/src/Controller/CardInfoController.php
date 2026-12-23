<?php
namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\CardInfoReport;
use Report\Export\CardInfoExport;

class CardInfoController extends AbstractActionController
{
    private $cardInfoReport;
    
    public function __construct(CardInfoReport $cardInfoReport)
    {
        $this->cardInfoReport                = $cardInfoReport;
    }
    
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'agency_id'             => $this->params()->fromQuery('agency_id', 0),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
            'act'                   => (int)$this->params()->fromQuery('act', 0),
        );
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ( $iHeadquarter == 1 ) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        }
        else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }
        
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
        );
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        $optionSource           = $this->CardOption()->optionSource();
        
        $aTotalResult = array();
        if ( $aFilter['act'] == 2 ) {
            
            $aResult = $this->cardInfoReport->getList($infoAccount, $aFilter);
            $aFilter['total_row'] = count($aResult);

            if ( $aFilter['total_row'] > 0 && $aFilter['total_row'] < 5000 ) {
                $aOption = array(
                    'filter'                => $aFilter,
                    'optionProvince'        => $optionProvince,
                    'optionProvinceCode'    => $optionProvinceCode,
                    'optionSource'          => $optionSource,
                );

                $oCardInfoExport = new CardInfoExport();
                $oCardInfoExport->export($aResult, $aOption);
                exit();
            }
            else {
                $aFilter['act'] = 1;
            }
        }
        
        $iLimit = 30;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;
        
        $oPaginator = $this->cardInfoReport->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);
        
        $optionCardPartner = array();
        if ( (int)$aFilter['card_partner_id'] > 0 ) {
            $infoCardPartner = $this->CommonFunction()->getInfoCardPartner($aFilter['card_partner_id']);
            if ( isset($infoCardPartner['id']) ) {
                $sVal = $infoCardPartner['customer_code'] .'. '. $infoCardPartner['contract_code_postpaid'] .'. '. $infoCardPartner['name'];
                $optionCardPartner = array(
                    $infoCardPartner['id'] => $sVal
                );
            }
        }
        
        $optionAgency = array();
        if ( (int)$aFilter['agency_id'] > 0 ) {
            $infoAgency = $this->CommonFunction()->getInfoAgency($aFilter['agency_id']);
            if ( isset($infoAgency['id']) ) {
                $id = $infoAgency['id'];
                $optionAgency[$id] = $infoAgency['fullname'];
            }
        }
        
        return new ViewModel([
            'iHeadquarter'              => $iHeadquarter,
            'aFilter'                   => $aFilter,
            'iOffset'                   => $iOffset,
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'optionProvinceCode'        => $optionProvinceCode,
            'optionSource'              => $optionSource,
            'optionCardPartner'         => $optionCardPartner,
            'optionAgency'              => $optionAgency,
        ]);
    }
}

