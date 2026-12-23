<?php

namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Report\Model\AgencyReport;
use Report\Export\AgencyExport;


class AgencyController extends AbstractActionController
{
    private $agencyReport;

    public function __construct(AgencyReport $agencyReport)
    {
        $this->agencyReport = $agencyReport;
    }
    public function indexAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'role_id'       => $this->params()->fromQuery('role_id', 0),
            'fullname'      => $this->params()->fromQuery('fullname'),
            'username'      => $this->params()->fromQuery('username'),
            'status'        => $this->params()->fromQuery('status', -1),
            'act'           => $this->params()->fromQuery('act', 0),

        );

        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ($iHeadquarter == 1) {
            $aFilter['province_id'] = (int)$this->params()->fromQuery('province_id', 0);
        } else {
            $aFilter['province_id'] = $infoAccount->province_id;
        }

        $aFilterOption = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'agency_id'     => $this->CurrentAccount()->id,
            'role_id'       => $this->CurrentAccount()->role_id,
            'super_admin'   => $this->CurrentAccount()->super_admin,
            'lead_group'    => $this->CurrentAccount()->lead_group,
        );
        $optionRole         = $this->AccountOption()->optionAllRole($aFilterOption);
        $optionStatus       = $this->CommonOption()->optionStatus();
        $optionProvince     = $this->CommonOption()->optionProvince();


        if ($aFilter['act'] == 2) {
            $aResult = $this->agencyReport->getList($infoAccount, $aFilter);

            $aOption = array(
                'filter'                    => $aFilter,
                'optionStatus'              => $optionStatus,
                'optionRole'                => $optionRole
            );

            $CardPartnerExport = new AgencyExport();
            $CardPartnerExport->export($aResult, $aOption);
            exit();
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $aPaginator = $this->agencyReport->getList($infoAccount, $aFilter);
        $aPaginator->setCurrentPageNumber($iPage);
        $aPaginator->setItemCountPerPage($iLimit);


        return new ViewModel([
            'iHeadquarter'          => $iHeadquarter,
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'aPaginator'            => $aPaginator,
            'optionRole'            => $optionRole,
            'optionStatus'          => $optionStatus,
            'optionProvince'        => $optionProvince
        ]);
    }
}