<?php
namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;
use Laminas\Db\Sql\Expression;

class CPStatementReport
{
    
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataReport($id)
    {
        $select = new Select();
        $select->from(['cps' => 'card_partner_statement']);
        
        $select->join(
            'card_partner',
            'cps.card_partner_id = card_partner.id',
            array(
                'card_partner_name' => 'name',
                'address',
                'tax_code',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'card_partner_contract',
            'cps.contract_id = card_partner_contract.id',
            array(
                'contract_code_cms'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['bu' => 'business_unit'],
            new Expression('(cps.id = bu.province_id AND cps.company_id = bu.company_id AND bu.is_deleted = 0)'),
            [
                'bu_code'       => 'code',
                'bu_name'       => 'name',
                'bu_address'    => 'address',
                'bu_tax_code'   => 'tax_code',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'statement_adjust',
            'cps.id = statement_adjust.statement_id',
            array(
                'adjust_amount_before_tax',
                'adjust_amount_tax',
                'adjust_amount_total',
                'adjust_discount',
                'adjust_payment_amount',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cps.id', $id);
        
        $select->where($where);
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getList($infoAccount, $aFilter)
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
        
        $stmt->prepare('call p_report_tonghop_duno_saoke_v02(?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aFilter['customer_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(6, $sFromDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(7, $sToDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(8, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(9, $aFilter['page_size'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        
        return $aResult;
    }
    
    public function getListV2($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['sta' => 'card_partner_statement']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'sta.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'address',
                'tax_code',
                'contract_code_postpaid',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'province',
            'sta.province_id = province.id',
            [
                'province_name' => 'name',
                'province_code' => 'code',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'sta.agency_followup = agency.id',
            [
                'agency_fullname' => 'fullname',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            [
                'adj' => 'statement_adjust'
            ],
            'adj.statement_id = sta.id',
            [
                'adjust_amount_total',
                'adjust_discount',
                'adjust_amount_before_tax',
                'adjust_amount_tax',
                'adjust_payment_amount',
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('sta.company_id', $infoAccount['company_id']);
        $where->greaterThan('sta.amount_after_discount', 0);
        
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('sta.province_id', $aFilter['province_id']);
        } else {
            $where->notEqualTo('sta.province_id', 99);
        }
        
        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('sta.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if (isset($aFilter['card_partner_group']) && $aFilter['card_partner_group'] > 0) {
            $where->equalTo('cp.vip_type', $aFilter['card_partner_group']);
        }
        
        
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $oFromDateTime = new \DateTime($aFilter['from-date']);
            $sFromDate = $oFromDateTime->format('Y-m-d 00:00:00');
            $oToDate = new \DateTime($aFilter['to-date']);
            $sToDate = $oToDate->format('Y-m-d 23:59:59');
            
            $where->between('sta.statement_date', $sFromDate, $sToDate);
        }
        
        $select->where($where);
        $select->order('province.code ASC, cp.name ASC, sta.statement_date DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        
        return $aResult;
    }
    
    public function getListV3($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['sta' => 'card_partner_statement']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'sta.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'address',
                'tax_code',
                'contract_code_postpaid',
            ],
            $select::JOIN_LEFT
            );
        
        $select->join(
            'province',
            'sta.province_id = province.id',
            [
                'province_name' => 'name',
                'province_code' => 'code',
            ],
            $select::JOIN_LEFT
            );
        
        $select->join(
            'agency',
            'sta.agency_followup = agency.id',
            [
                'agency_fullname' => 'fullname',
            ],
            $select::JOIN_LEFT
            );
        
        $select->join(
            [
                'adj' => 'statement_adjust'
            ],
            'adj.statement_id = sta.id',
            [
                'adjust_amount_total',
                'adjust_discount',
                'adjust_amount_before_tax',
                'adjust_amount_tax',
                'adjust_payment_amount',
            ],
            $select::JOIN_LEFT
            );
        
        $where = new Where();
        $where->equalTo('sta.company_id', $infoAccount['company_id']);
        $where->greaterThan('sta.amount_after_discount', 0);
        
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('sta.province_id', $aFilter['province_id']);
        } else {
            $where->notEqualTo('sta.province_id', 99);
        }
        
        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('sta.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if (isset($aFilter['card_partner_group']) && $aFilter['card_partner_group'] > 0) {
            $where->equalTo('cp.vip_type', $aFilter['card_partner_group']);
        }
        
        if ( isset($aFilter['export_type']) && in_array($aFilter['export_type'], [0, 1]) ) {
            $where->equalTo('sta.created_invoice', $aFilter['export_type']);
        }
        
        if ( isset($aFilter['export_status']) && in_array($aFilter['export_status'], [0, 1, 2]) ) {
            $where->equalTo('sta.created_invoice', $aFilter['export_status']);
        }
        
        if ( !empty($aFilter['invoice_range']) ) {
            $aInvoiceRange = explode("-", $aFilter['invoice_range']);
            if ( isset($aInvoiceRange[0]) && isset($aInvoiceRange[1]) ) {
                $where->expression(" (DATE_FORMAT(sta.deb_statement_tdate, '%Y') = ?)  ", $aInvoiceRange[1]);
                $where->expression(" (DATE_FORMAT(sta.deb_statement_tdate, '%m') = ?)  ", $aInvoiceRange[0]);
            }
        }
        
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $oFromDateTime = new \DateTime($aFilter['from-date']);
            $sFromDate = $oFromDateTime->format('Y-m-d 00:00:00');
            $oToDate = new \DateTime($aFilter['to-date']);
            $sToDate = $oToDate->format('Y-m-d 23:59:59');
            
            $where->between('sta.statement_date', $sFromDate, $sToDate);
        }
        
        $select->where($where);
        $select->order('sta.statement_date DESC, province.code ASC, cp.name ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        
        return $aResult;
    }
    
    public function getListStatementPayment($infoAccount, $aFilter)
    {
        $sFromDate = $sToDate = '';
        $oFromDate = new \DateTime($aFilter['from-date']);
        $sFromDate = $oFromDate->format('Y-m-d 00:00:00');
        $oToDate = new \DateTime($aFilter['to-date']);
        $sToDate = $oToDate->format('Y-m-d 23:59:59');
        
       
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $stmt->prepare('call card_partner_statement_payment(?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $sFromDate, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(5, $sToDate, \PDO::PARAM_STR);
        
        $stmt->execute();
        $aResult = $stmt->getReSource()->fetchAll(\PDO::FETCH_ASSOC);
        $stmt->getResource()->closeCursor();
        
        return $aResult;
    }
    
    public function getListSaveFile($aFilter)
    {
        $select = new Select();
        $select->from(['sta' => 'card_partner_statement']);
        
        $select->join(
            'agency',
            'sta.agency_followup = agency.id',
            [
                'agency_created_at' => 'create_date',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'card_partner',
            'sta.card_partner_id = card_partner.id',
            [
                'card_partner_name' => 'name',
                'address',
                'tax_code',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'card_partner_contract',  
            'sta.contract_id = card_partner_contract.id',
            [
                'contract_code_cms'
            ],
            $select::JOIN_LEFT
        );
        
        /*
        $select->join(
            ['sta' => 'card_partner_statement'],
            'sta.contract_id = card_partner_contract.id',
            [
                'contract_code_cms'
            ],
            $select::JOIN_LEFT
        );
        */
        
        $where = new Where();
        $where->equalTo('sta.company_id', $aFilter['company_id']);
        $where->greaterThan('sta.amount_after_discount', 0);
        //$where->equalTo('sta.status', 1);
        
        
        if (isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0) {
            $where->equalTo('sta.agency_followup', $aFilter['agency_id']);
        }
        
        $oDateTime = new \DateTime($aFilter['statement_date']);
        $sStatementDate = $oDateTime->format('Y-m-d');
        $where->expression(" (sta.statement_date = ?)", array($sStatementDate));
        
        $select->where($where);
        //$select->order('sta.amount_after_discount DESC');
        
        $iLimit     = (int)$aFilter['limit'];
        $iOffset    = (int)$aFilter['offset'];
        
        $select->limit($iLimit);
        $select->offset($iOffset);
        
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        
        return $aResult->toArray();
    }
}

