<?php
namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\CPContractReport;
use Report\Export\CPContractExport;

class CPContractController extends AbstractActionController
{

    private $cpContract;

    public function __construct(CPContractReport $cpContract)
    {
        $this->cpContract = $cpContract;
    }

    function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id', 0),
            'from-date'             => $this->params()->fromQuery('from-date'),
            'to-date'               => $this->params()->fromQuery('to-date'),
            'act'                   => $this->params()->fromQuery('act', 0),
        );

        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id');
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }

        $optionProvince     = $this->CommonOption()->optionProvince();

        if ($aFilter['act'] == 2) {
            $aResult = $this->cpContract->getList($infoAccount, $aFilter);
            $aOption = array(
                'filter'                => $aFilter,
                'optionProvince'        => $optionProvince,
            );

            $aCPContractExport = new CPContractExport();
            $aCPContractExport->export($aResult, $aOption);
            exit();
        }

        $oPaginator = $this->cpContract->getList($infoAccount, $aFilter);
        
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

        return new ViewModel([
            'oPaginator'                => $oPaginator,
            'optionProvince'            => $optionProvince,
            'aFilter'                   => $aFilter,
            'optionCardPartner'         => $optionCardPartner,
        ]);
    }
}