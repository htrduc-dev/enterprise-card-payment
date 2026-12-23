<?php

namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Db\Sql\Expression;
use Laminas\Paginator\Paginator;
use Laminas\Paginator\Adapter;



class CPContractReport
{
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function getList($infoAccount, $aFilter)
    {
        $sFromDate = $sToDate = '';
        if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
            $oFromDate = new \DateTime($aFilter['from-date']);
            $sFromDate = $oFromDate->format('Y-m-d') ." 00:00:00";;
            $oToDate = new \DateTime($aFilter['to-date']);
            $sToDate = $oToDate->format('Y-m-d') ." 23:59:59";
        }

        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $stmt->prepare('call report_card_partner_postpaid(?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['unblock_status'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $sFromDate, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(6, $sToDate, \PDO::PARAM_STR);
        $aQueryData = $stmt->execute();

        /*
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        if ($aFilter['act'] == 2) {
            return $aResult;
        }
        $aResult = new Paginator(new Adapter\ArrayAdapter($aResult));
        */
        
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        return $aResult;
    }
}