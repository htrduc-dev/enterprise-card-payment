<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class CardPartnerStatementTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $this->tableGateway->insert($aData);
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'province_id'   => $aFilter['province_id'],
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['statement_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV4($id)
    {
        $select = new Select();
        $select->from(array('sta' => 'card_partner_statement'));
        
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
        $where->equalTo('sta.id', $id);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(array('sta' => 'card_partner_statement'));
        
        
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
        //$where->equalTo('sta.province_id', $infoAccount['province_id']);
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('sta.province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("sta.province_id", 99);
        }
        
        $where->greaterThan('sta.amount_total', 0);
        
        if ( !empty($aFilter['customer_code']) ) {
            //$where->equalTo('sta.customer_code', trim($aFilter['customer_code']));
            $where->like('sta.customer_code', '%'. trim($aFilter['customer_code']) .'%');
        }
        
        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('sta.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if (isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0) {
            $where->equalTo('sta.agency_followup', $aFilter['agency_id']);
        }
        
        if (isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2]) ) {
            $where->equalTo('sta.status', $aFilter['status']);
        }
        
        if ( !empty($aFilter['invoice_range']) ) {
            $aInvoiceRange = explode("-", $aFilter['invoice_range']);
            if ( isset($aInvoiceRange[0]) && isset($aInvoiceRange[1]) ) {
                $where->expression(" (DATE_FORMAT(deb_statement_tdate, '%Y') = ?)  ", $aInvoiceRange[1]);
                $where->expression(" (DATE_FORMAT(deb_statement_tdate, '%m') = ?)  ", $aInvoiceRange[0]);
            }
        }
        
        if ( !empty($aFilter['amount_range']) ) {
            $aAmountRange = explode("-", $aFilter['amount_range']);
            $iLowerLimit = (int)$aAmountRange[0];
            $iUpperLimit = (int)$aAmountRange[1];
            if ($iLowerLimit == 1000000000) {
                $where->greaterThanOrEqualTo('sta.amount_total', 1000000000);
            }
            else {
                $where->between('sta.amount_total', $iLowerLimit, $iUpperLimit);
            }
        }

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (sta.statement_date BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        // if ( !empty($aFilter['date_range']) ) {
        //     $aDateRange = explode("::", $aFilter['date_range']);
            
        //     if ( !empty($aDateRange[0]) ) {
        //         $oFromDate = new \DateTime($aDateRange[0]);
        //         $sFromDate = $oFromDate->format('Y-m-d H:i:s');
        //         $where->equalTo('sta.deb_statement_fdate', $sFromDate);
        //     }
            
        //     if ( !empty($aDateRange[1]) ) {
        //         $oToDate = new \DateTime($aDateRange[1]);
        //         $sToDate = $oToDate->format('Y-m-d H:i:s');
        //         $where->equalTo('sta.deb_statement_tdate', $sToDate);
        //     }
        // }

        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            if (!empty($aDateRange[0])) {
                $sFromDateTime  = FormatDateMyLib::validYDMhis($aDateRange[0]);
                $where->equalTo('sta.deb_statement_fdate', $sFromDateTime);
            }

            if (!empty($aDateRange[1])) {
                $sToDateTime    = FormatDateMyLib::validYDMhis($aDateRange[1]);
                $where->equalTo('sta.deb_statement_tdate', $sToDateTime);
            }
        }
        
        // $where->equalTo('card_partner.is_deleted', 0);
        
        $select->where($where);
        $select->order('sta.deb_statement_tdate DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('card_partner_statement');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('province_id', $aFilter['province_id']);
        }
        
        $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        
        $where->equalTo('status', $aFilter['status']);
        
        $select->where($where);
        $select->order('created_at DESC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

