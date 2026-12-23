<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class HOCardPartnerTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $select->join(
            'province',
            'card_partner.province_id = province.id',
            array(
                'province_name' => 'name',
                'province_code' => 'code',
            ),
            $select::JOIN_LEFT
        );
        
        
        $select->join(
            'agency',
            'card_partner.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('card_partner.province_id', $aFilter['province_id']);
        }
        
        if ( isset($aFilter['type']) && in_array($aFilter['type'], [0,1,2,3,4]) ) {
            $where->equalTo('card_partner.partner_type', $aFilter['type']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('card_partner.name', '%'.$aFilter['name'].'%');
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->equalTo('card_partner.customer_code', trim($aFilter['customer_code']));
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('card_partner.tax_code', trim($aFilter['tax_code']));
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3])) {
            $where->equalTo('card_partner.status', $aFilter['status']);
        }
        
        if ( isset($aFilter['discount_id']) && $aFilter['discount_id'] > 0 ) {
            $where->equalTo('card_partner.discount_id', $aFilter['discount_id']);
        }
        
        if ( isset($aFilter['request_update_status']) && in_array($aFilter['request_update_status'], [0,1])) {
            $where->equalTo('card_partner.request_update_status', $aFilter['request_update_status']);
        }
        
        // if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
        //     $oFromDate = new \DateTime($aFilter['from-date']);
        //     $sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
        //     $oToDate = new \DateTime($aFilter['to-date']);
        //     $sToDate = $oToDate->format('Y-m-d') . " 23:59:59";
        //     $where->between('trip.time_start_go', $sFromDate, $sToDate);
        // }
        
        
        $select->where($where);
        $select->order('card_partner.create_date DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ( $aFilter['act'] == 2 ) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
    }
    
    public function getListInvoice($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $select->join(
            'agency',
            'card_partner.agency_followup = agency.id',
            array(
                'agency_fullname' => 'fullname',
            ),
            $select::JOIN_LEFT
            );
        
        $where = new Where();
        $where->equalTo('card_partner.company_id', $infoAccount['company_id']);
        $where->equalTo('card_partner.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('card_partner.agency_id', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('name', '%'.$aFilter['name'].'%');
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('invoice_tax_code', $aFilter['tax_code']);
        }
        
        
        if ( $aFilter['personal_type'] == 'enterprise' ) {
            $where->in('personal_type', [1, 4]);
        }
        elseif ( $aFilter['personal_type'] == 'personal' ) {
            $where->in('personal_type', [2, 3]);
        }
        
        
        
        $where->equalTo('card_partner.is_deleted', 0);
        $select->where($where);
        $select->order('card_partner.create_date DESC');
        
        $aResult = array();
        if ( $aFilter['act'] == 2 ) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByCode($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'customer_code'     => $aFilter['customer_code'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'province_id'   => $aFilter['province_id'],
            'id'            => $aFilter['card_partner_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['card_partner_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV4($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $select->join(
            'province',
            'card_partner.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        
        $select->join(
            'agency',
            'card_partner.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $aFilter['company_id']);
        $where->equalTo('card_partner.id', $aFilter['card_partner_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getDataView($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        
        $select->join(
            'province',
            'card_partner.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agn1' => 'agency'],
            'card_partner.agency_id = agn1.id',
            array(
                'agn_creator' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agn2' => 'agency'],
            'card_partner.agency_followup = agn2.id',
            array(
                'agn_followup' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $aFilter['company_id']);
        $where->equalTo('card_partner.id', $aFilter['card_partner_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function findOneByUsername($value)
    {
        $rowset = $this->tableGateway->select(['partner_username' => $value]);
        $row = $rowset->current();
        return $row;
    }
    
    public function add($aData)
    {
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        
        $otherTable = new TableGateway('card_partner_action_log', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    
    
    
    public function updateStatus($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_partner_update_status(?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['status_step'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['created_by'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['notes'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
    }
    
    public function checkExistCode($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('customer_code', $aFilter['customer_code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistTaxCode($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('tax_code', $aFilter['tax_code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistCodeType($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        
        if ( $aFilter['partner_type'] == 1 ) {
            $where->equalTo('partner_cmt', $aFilter['partner_code_type']);
        }
        else {
            $where->equalTo('tax_code', $aFilter['partner_code_type']);
        }
        
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}

