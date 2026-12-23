<?php
namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\Sql\Expression;
use Application\MyLib\FormatDateMyLib;
use Laminas\Paginator\Adapter\ArrayAdapter;


class CardPayTransReport
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getList($infoAccount, $aFilter, &$aTotalResult)
    {
        
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'log.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'customer_code',
                'contract_code_postpaid',
                'contract_code_prepaid'
            ],
            $select::JOIN_LEFT
        );
         
        $select->join(
            'agency',
            'log.card_agency_id = agency.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
         );
         
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        $where->equalTo('log.status', 1);
        //$where->expression('log.status > 0', []);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('log.driver_province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("log.card_province_id", 99);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('log.card_agency_id', $aFilter['agency_id']);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('log.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('log.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['driver_code']) ) {
            $where->equalTo('log.driver_code', $aFilter['driver_code']);
        }
        
        if ( !empty($aFilter['taxi_code']) ) {
            $where->equalTo('log.taxi_code', $aFilter['taxi_code']);
        }
        
        if ( !empty($aFilter['driver_name']) ) {
            $where->like('log.driver_name', '%' . $aFilter['driver_name'] . '%');
        }
                
        if ( isset($aFilter['amount']) && (int)$aFilter['amount'] > 0 ) {
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $iAmount = $oFilterNumber->filter($aFilter['amount']);
            $where->equalTo('log.paid_amount', $iAmount);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        }
        
        $sFromDateTime = $sToDateTime = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $sFromDateTime  = FormatDateMyLib::validYDMhis($aDateRange[0]);
            }
            
            if ( !empty($aDateRange[1]) ) {
                //$sToDateTime    = FormatDateMyLib::validYDMhis($aDateRange[1]);
                $oDateTime = new \DateTime($aDateRange[1]);
                $oDateTime->modify("-1 second");
                $sToDateTime = $oDateTime->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime']) ) {
                $sFromDateTime  = FormatDateMyLib::filterToYDMhis($aFilter['from-datetime']);
                $sToDateTime    = FormatDateMyLib::filterToYDMhis($aFilter['to-datetime']);
            }
        }
        
        if ( !empty($sFromDateTime) && !empty($sToDateTime) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDateTime, $sToDateTime));
        }
        
        $select->where($where);
        $select->order('log.date_for_report DESC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
            
            $selectTotal = new Select();
            $selectTotal->columns(array(
                'coltol_row'                => new Expression(' SUM(1) '),
                'coltol_amount'             => new Expression(' SUM(paid_amount) '),
            ));
            $selectTotal->from(['log' => 'card_pay_trans']);
            $selectTotal->where($where);
            
            //echo $selectTotal->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
            
            $aTotalResult = $this->tableGateway->selectWith($selectTotal);
            $aTotalResult = $aTotalResult->current();
        }
        
        return $aResult;
    }
    
    
    public function detailByPartner($infoAccount, $aFilter, &$aTotalResult)
    {
        $aResult = array();
        if ( isset($aFilter['limit_range_date']) && $aFilter['limit_range_date'] > 31 ) {
            $aResult = new  Paginator(new ArrayAdapter());
            return $aResult;
        }
        
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'log.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'customer_code',
                'contract_code_postpaid',
                'contract_code_prepaid'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'log.card_agency_id = agency.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        $where->equalTo('log.status', 1);
        $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('log.driver_province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("log.card_province_id", 99);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('log.card_agency_id', $aFilter['agency_id']);
        }
        
        if ( !empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime']) ) {
            $sFromDateTime  = FormatDateMyLib::filterToYDMhis($aFilter['from-datetime']);
            $sToDateTime    = FormatDateMyLib::filterToYDMhis($aFilter['to-datetime']);
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDateTime, $sToDateTime));
        }
        
        $select->where($where);
        $select->order('log.card_name ASC, log.card_id ASC, log.date_for_report DESC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
            
            $selectTotal = new Select();
            $selectTotal->columns(array(
                'coltol_row'                => new Expression(' SUM(1) '),
                'coltol_amount'             => new Expression(' SUM(paid_amount) '),
            ));
            $selectTotal->from(['log' => 'card_pay_trans']);
            $selectTotal->where($where);
            
            //echo $selectTotal->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
            
            $aTotalResult = $this->tableGateway->selectWith($selectTotal);
            $aTotalResult = $aTotalResult->current();
        }
        
        return $aResult;
    }
    
    
    public function getListDebt($infoAccount, $aFilter)
    {
        $sFromDate = $sToDate = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oToDate = new \DateTime($aDateRange[1]);
                $sToDate = $oToDate->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
                $oFromDate = new \DateTime($aFilter['from-date']);
                $sFromDate = $oFromDate->format('Y-m-d') ." 00:00:00";;
                $oToDate = new \DateTime($aFilter['to-date']);
                $sToDate = $oToDate->format('Y-m-d') ." 23:59:59";
            }
        }
        
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $stmt->prepare('call report_chitiet_congno_thetrasau(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aFilter['card_number'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(6, $aFilter['client_phone'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(7, $aFilter['driver_phone'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(8, $aFilter['driver_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(9, $aFilter['taxi_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(10, $aFilter['taxi_serial'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(11, $aFilter['driver_name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(12, $sFromDate, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(13, $sToDate, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(14, $aFilter['act'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(15, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(16, $aFilter['page_size'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        
        return $aResult;
    }
    
    public function getListDebtV1($infoAccount, $aFilter, &$iTotalRow)
    {
        $sFromDate = $sToDate = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oToDate = new \DateTime($aDateRange[1]);
                $sToDate = $oToDate->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
                $oFromDate = new \DateTime($aFilter['from-date']);
                $sFromDate = $oFromDate->format('Y-m-d') ." 00:00:00";;
                $oToDate = new \DateTime($aFilter['to-date']);
                $sToDate = $oToDate->format('Y-m-d') ." 23:59:59";
            }
        }

        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);

            if (!empty($aDateRange[0])) {
                $sFromDateTime  = FormatDateMyLib::validYDMhis($aDateRange[0]);
            }

            if (!empty($aDateRange[1])) {
                $sToDateTime    = FormatDateMyLib::validYDMhis($aDateRange[1]);
            }
        } else {
            if (!empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime'])) {
                $sFromDateTime  = FormatDateMyLib::filterToYDMhis($aFilter['from-datetime']);
                $sToDateTime    = FormatDateMyLib::filterToYDMhis($aFilter['to-datetime']);
            }
        }
        
        
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $stmt->prepare('call report_chitiet_congno_thetrasau_v01(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @result_total_row)');
        
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aFilter['card_number'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(6, $aFilter['client_phone'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(7, $aFilter['driver_phone'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(8, $aFilter['driver_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(9, $aFilter['taxi_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(10, $aFilter['taxi_serial'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(11, $aFilter['driver_name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(12, $sFromDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(13, $sToDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(14, $aFilter['act'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(15, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(16, $aFilter['page_size'], \PDO::PARAM_INT);
        
        $stmt->execute();
        $aResult = $stmt->getResource()->fetchAll(\PDO::FETCH_ASSOC);
        $stmt->getResource()->closeCursor();
        
        $stmt2 = $dbAdapter->createStatement();
        $stmt2->prepare("SELECT @result_total_row AS total_row");
        $stmt2->execute();
        $aResultTotal = $stmt2->getResource()->fetch(\PDO::FETCH_ASSOC);
        $stmt2->getResource()->closeCursor();
        
        $iTotalRow = isset($aResultTotal['total_row']) ? (int)$aResultTotal['total_row'] : 0;
        
        return $aResult;
    }
    
    public function detailPartner($infoAccount, $aFilter, &$aTotalResult)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        
        $select->join(
            ['cp' => 'card_partner'],
            'log.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'customer_code',
                'contract_code_postpaid',
                'contract_code_prepaid'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'log.card_agency_id = agency.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        $where->equalTo('log.status', 1);
        //$where->expression('log.status > 0', []);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('log.card_province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo('log.card_province_id', 99);
        }
        
        /*
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('log.card_agency_id', $infoAccount['id']);
        }
        */
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('log.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('log.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['driver_name']) ) {
            $where->like('log.driver_name', '%' . $aFilter['driver_name'] . '%');
        }
        
        if ( isset($aFilter['amount']) && (int)$aFilter['amount'] > 0 ) {
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $iAmount = $oFilterNumber->filter($aFilter['amount']);
            $where->equalTo('log.paid_amount', $iAmount);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if ( isset($aFilter['card_partner_group']) && $aFilter['card_partner_group'] > 0 ) {
            $where->equalTo('cp.vip_type', $aFilter['card_partner_group']);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('log.card_agency_id', $aFilter['agency_id']);
        }

        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);

            if (!empty($aDateRange[0])) {
                $sFromDateTime  = FormatDateMyLib::validYDMhis($aDateRange[0]);
            }

            if (!empty($aDateRange[1])) {
                //$sToDateTime    = FormatDateMyLib::validYDMhis($aDateRange[1]);
                $oDateTime = new \DateTime($aDateRange[1]);
                $oDateTime->modify("-1 second");
                $sToDateTime = $oDateTime->format('Y-m-d H:i:s');
            }
        } else {
            if (!empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime'])) {
                $sFromDateTime  = FormatDateMyLib::filterToYDMhis($aFilter['from-datetime']);
                $sToDateTime    = FormatDateMyLib::filterToYDMhis($aFilter['to-datetime']);
            }
        }

        if ( !empty($sFromDateTime) && !empty($sToDateTime) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDateTime, $sToDateTime));
        }
        
        
        $select->where($where);
        
        $select->order('log.date_for_report DESC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
            
            $selectTotal = new Select();
            $selectTotal->columns(array(
                'coltol_row'                => new Expression(' SUM(1) '),
                'coltol_amount'             => new Expression(' SUM(paid_amount) '),
            ));
            $selectTotal->from(['log' => 'card_pay_trans']);
            $selectTotal->join(
                ['cp' => 'card_partner'],
                'log.card_partner_id = cp.id',
                [
                    'card_partner_name' => 'name',
                    'customer_code',
                    'contract_code_postpaid',
                    'contract_code_prepaid'
                ],
                $select::JOIN_LEFT
            );
            
            $selectTotal->where($where);
            
            //echo @$selectTotal->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
            
            $aTotalResult = $this->tableGateway->selectWith($selectTotal);
            $aTotalResult = $aTotalResult->current();
        }
        
        return $aResult;
    }
    
    public function totalCardPostpaid($infoAccount, $aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if (!empty($aDateRange[0])) {
                $sFromDateTime  = FormatDateMyLib::validYDMhis($aDateRange[0]);
            }
            
            if (!empty($aDateRange[1])) {
                $sToDateTime    = FormatDateMyLib::validYDMhis($aDateRange[1]);
            }
        } 
        else {
            if (!empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime'])) {
                $sFromDateTime  = FormatDateMyLib::filterToYDMhis($aFilter['from-datetime']);
                $sToDateTime    = FormatDateMyLib::filterToYDMhis($aFilter['to-datetime']);
            }
        }
        
        $stmt->prepare('call p_report_tonghop_congno_trasau(?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $sFromDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $sToDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(5, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aFilter['page_size'], \PDO::PARAM_INT);
        
        $stmt->execute();
        $aResult = $stmt->getReSource()->fetchAll(\PDO::FETCH_ASSOC);
        $stmt->getResource()->closeCursor();
        
        
        return $aResult;
        
    }
    
    public function getListDetailStatement($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        
        $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('log.status', 1);
        
        $sFromDate = $sToDate = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oDateTime = new \DateTime($aDateRange[1]);
                $oDateTime->modify("-1 second");
                $sToDate = $oDateTime->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
                $oFromDate = new \DateTime($aFilter['from-date']);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
                $oToDate = new \DateTime($aFilter['to-date']);
                $sToDate = $oToDate->format('Y-m-d H:i:s');
            }
        }
        if ( !empty($sFromDate) && !empty($sToDate) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
        }
        
        $select->where($where);
        
        $select->order('log.card_name ASC, log.card_id ASC, log.date_for_report DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        
        return $aResult;
    }
    
    public function getListDetailStatementV2($aFilter)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $aFilter['company_id']);
        
        $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('log.status', 1);
        
        $oFromDate = new \DateTime($aFilter['from-date']);
        $sFromDate = $oFromDate->format('Y-m-d H:i:s');
        $oToDate = new \DateTime($aFilter['to-date']);
        $sToDate = $oToDate->format('Y-m-d H:i:s');
        $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
        
        $select->where($where);
        
        $select->order('log.card_name ASC, log.card_id ASC, log.date_for_report DESC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        $aResult = $this->tableGateway->selectWith($select);
        
        return $aResult;
    }
    
    public function province($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns(array(
            'total_record'              => new Expression(' SUM(1) '),
            'total_amount'              => new Expression(' SUM(paid_amount) '),
            'total_amount_postpaid'     => new Expression(' SUM(if(card_type=0, paid_amount, 0)) '),
            'total_amount_prepaid'      => new Expression(' SUM(if(card_type=1, paid_amount, 0)) '),
        ));
        
        $select->from(['log' => 'card_pay_trans']);
        
        $select->join(
            'province',
            'log.driver_province_id = province.id',
            array(
                'province_name' => 'name',
                'province_code' => 'code'
            ),
            $select::JOIN_LEFT
        );
      
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        $where->equalTo('log.status', 1);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('log.driver_province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("log.driver_province_id", 99);
            $where->notEqualTo("log.card_company_id", 99);
        }
        
        $sFromDateTime = $sToDateTime = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime']) ) {
                $oFromDateTime = new \DateTime($aFilter['from-datetime']);
                $sFromDateTime = $oFromDateTime->format('Y-m-d H:i:s');
                $oToDateTime = new \DateTime($aFilter['to-datetime']);
                $sToDateTime = $oToDateTime->format('Y-m-d H:i:s');
            }
        }
        if ( !empty($sFromDateTime) && !empty($sToDateTime) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDateTime, $sToDateTime));
        }
        
        $select->where($where);
        $select->group('log.driver_province_id');
        $select->order('province.code ASC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function getListOffline($infoAccount, $aFilter, &$aTotalResult)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'log.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'customer_code',
                'contract_code_postpaid',
                'contract_code_prepaid'
            ],
            $select::JOIN_LEFT
            );
        
        $select->join(
            'agency',
            'log.card_agency_id = agency.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        $where->equalTo('log.status', 1);
        $where->equalTo('log.trans_type', 5);
        //$where->expression('log.status > 0', []);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('log.driver_province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("log.card_province_id", 99);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('log.card_agency_id', $aFilter['agency_id']);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('log.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('log.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['driver_code']) ) {
            $where->equalTo('log.driver_code', $aFilter['driver_code']);
        }
        
        if ( !empty($aFilter['taxi_code']) ) {
            $where->equalTo('log.taxi_code', $aFilter['taxi_code']);
        }
        
        if ( !empty($aFilter['driver_name']) ) {
            $where->like('log.driver_name', '%' . $aFilter['driver_name'] . '%');
        }
        
        if ( isset($aFilter['amount']) && (int)$aFilter['amount'] > 0 ) {
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $iAmount = $oFilterNumber->filter($aFilter['amount']);
            $where->equalTo('log.paid_amount', $iAmount);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        }
        
        $sFromDateTime = $sToDateTime = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $sToDateTime = $oToDateTime->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime']) ) {
                $oFromDateTime = new \DateTime($aFilter['from-datetime']);
                $sFromDateTime = $oFromDateTime->format('Y-m-d H:i:s');
                $oToDateTime = new \DateTime($aFilter['to-datetime']);
                $sToDateTime = $oToDateTime->format('Y-m-d H:i:s');
            }
        }
        if ( !empty($sFromDateTime) && !empty($sToDateTime) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDateTime, $sToDateTime));
        }
        
        $select->where($where);
        $select->order('log.date_for_report DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
            
            $selectTotal = new Select();
            $selectTotal->columns(array(
                'coltol_row'                => new Expression(' SUM(1) '),
                'coltol_amount'             => new Expression(' SUM(paid_amount) '),
            ));
            $selectTotal->from(['log' => 'card_pay_trans']);
            $selectTotal->where($where);
            
            //echo $selectTotal->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
            
            $aTotalResult = $this->tableGateway->selectWith($selectTotal);
            $aTotalResult = $aTotalResult->current();
        }
        
        return $aResult;
    }
    
    public function getListRefund($infoAccount, $aFilter, &$aTotalResult)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'log.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'customer_code',
                'contract_code_postpaid',
                'contract_code_prepaid'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'log.card_agency_id = agency.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
            );
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        $where->equalTo('log.status', 1);
        $where->equalTo('log.refund_status', 1);  
        $where->lessThan('log.paid_amount', 0);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('log.driver_province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("log.card_province_id", 99);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('log.card_agency_id', $aFilter['agency_id']);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('log.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('log.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['driver_code']) ) {
            $where->equalTo('log.driver_code', $aFilter['driver_code']);
        }
        
        if ( !empty($aFilter['taxi_code']) ) {
            $where->equalTo('log.taxi_code', $aFilter['taxi_code']);
        }
        
        if ( !empty($aFilter['driver_name']) ) {
            $where->like('log.driver_name', '%' . $aFilter['driver_name'] . '%');
        }
        
        if ( isset($aFilter['amount']) && (int)$aFilter['amount'] > 0 ) {
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $iAmount = $oFilterNumber->filter($aFilter['amount']);
            $where->equalTo('log.paid_amount', $iAmount);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        }
        
        $sFromDateTime = $sToDateTime = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDateTime = new \DateTime($aDateRange[0]);
                $sFromDateTime = $oFromDateTime->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oToDateTime = new \DateTime($aDateRange[1]);
                $oToDateTime->modify("-1 second");
                $sToDateTime = $oToDateTime->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime']) ) {
                $oFromDateTime = new \DateTime($aFilter['from-datetime']);
                $sFromDateTime = $oFromDateTime->format('Y-m-d H:i:s');
                $oToDateTime = new \DateTime($aFilter['to-datetime']);
                $sToDateTime = $oToDateTime->format('Y-m-d H:i:s');
            }
        }
        if ( !empty($sFromDateTime) && !empty($sToDateTime) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDateTime, $sToDateTime));
        }
        
        $select->where($where);
        $select->order('log.date_for_report DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
            
            $selectTotal = new Select();
            $selectTotal->columns(array(
                'coltol_row'                => new Expression(' SUM(1) '),
                'coltol_amount'             => new Expression(' SUM(paid_amount) '),
            ));
            $selectTotal->from(['log' => 'card_pay_trans']);
            $selectTotal->where($where);
            
            //echo $selectTotal->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
            
            $aTotalResult = $this->tableGateway->selectWith($selectTotal);
            $aTotalResult = $aTotalResult->current();
        }
        
        return $aResult;
    }
}

