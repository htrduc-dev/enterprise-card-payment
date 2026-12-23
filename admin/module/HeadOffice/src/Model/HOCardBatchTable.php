<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class HOCardBatchTable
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
    
    public function add($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'id' => $aFilter['batch_id'],
            'company_id' => $aFilter['company_id'],
            'province_id' => $aFilter['province_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id' => $aFilter['company_id'],
            'id' => $aFilter['batch_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV4($aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $select->join(
            'province',
            'card_batch.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'card_batch.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('card_batch.is_deleted', 0);
        $where->equalTo('card_batch.company_id', $aFilter['company_id']);
        $where->equalTo('card_batch.id', $aFilter['batch_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $select->join(
            'province',
            'card_batch.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'card_partner',
            'card_batch.card_partner_id = card_partner.id',
            array('card_partner_name' => 'name'),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'card_batch.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('card_batch.is_deleted', 0);
        $where->equalTo('card_batch.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('card_batch.province_id', $aFilter['province_id']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('card_batch.name', '%' . trim($aFilter['name']) . '%');
        }
        
        if ( !empty($aFilter['code']) ) {
            $where->equalTo('card_batch.code', trim($aFilter['code']));
        }
        
        if ( isset($aFilter['card_partner_id']) && (int)$aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('card_batch.card_partner_id', (int)$aFilter['card_partner_id']);
        }
        
        if ( isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0,1])) {
            $where->equalTo('card_batch.card_type', $aFilter['card_type']);
        }
        
        if ( isset($aFilter['active_status']) && in_array($aFilter['active_status'], [0,1,2,3])) {
            $where->equalTo('card_batch.active_status', $aFilter['active_status']);
        }
        
        $select->where($where);
        
        $select->order('card_batch.created_at DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function searchSelect($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('card_batch.company_id', $infoAccount['company_id']);
        $where->equalTo('card_batch.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('card_batch.agency_id', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('name', '%'.$aFilter['keyword'].'%');
        }
        
        $select->where($where);
        
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function optionSelect($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('card_batch.company_id', $infoAccount['company_id']);
        $where->equalTo('card_batch.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('card_batch.agency_id', $infoAccount['id']);
        }
        
        $where->equalTo('card_batch.card_partner_id', (int)$aFilter['card_partner_id']);
        
        if ( isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0,1])) {
            $where->equalTo('card_batch.card_type', $aFilter['card_type']);
        }
        
        $select->where($where);
        
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);
        
        if ( isset($aFilter['agency_privacy']) && $aFilter['agency_privacy'] == 1 ) {
            $where->equalTo('agency_id', $aFilter['agency_id']);
        }
        
        if ( isset($aFilter['card_type']) ) {
            $where->equalTo('card_type', $aFilter['card_type']);
        }
        
        $select->where($where);
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

