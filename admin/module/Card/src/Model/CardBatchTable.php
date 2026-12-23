<?php
namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class CardBatchTable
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
    
    public function updateStatus($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_batch_update_status(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['log_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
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
    
    public function getDataByImportId($iImportId)
    {
        $rowset = $this->tableGateway->select([
            'import_id' => (int)$iImportId,
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $select->join(
            'card_partner',
            'card_batch.card_partner_id = card_partner.id',
            array('card_partner_name' => 'name'),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('card_batch.is_deleted', 0);
        $where->equalTo('card_batch.company_id', $infoAccount['company_id']);
        $where->equalTo('card_batch.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('card_batch.agency_id', $infoAccount['id']);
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
    
    public function getListPending($infoAccount, $aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_batch_pending(?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $infoAccount['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $aFilter['code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(5, $aFilter['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aFilter['card_type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(7, $aFilter['status'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(8, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(9, $aFilter['page_size'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        return $aResult;
    }
    
    public function getListPendingV2($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['cb' => 'card_batch']);
        
        if ( isset($aFilter['status']) && $aFilter['status'] == 0 ) {
            $select->join(
                'agency',
                'cb.agency_id = agency.id',
                array(
                    'agency_creator' => 'fullname',
                ),
                $select::JOIN_LEFT
            );
        }
        elseif ( $aFilter['status'] == 2 || $aFilter['status'] == 3 ) {
            $select->join(
                'agency',
                'cb.process_by = agency.id',
                array(
                    'agency_name' => 'fullname',
                ),
                $select::JOIN_LEFT
            );
        }
        
        $select->join(
            'card_partner',
            'cb.card_partner_id = card_partner.id',
            array('card_partner_name' => 'name'),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cb.is_deleted', 0);
        $where->equalTo('cb.company_id', $infoAccount['company_id']);
        $where->equalTo('cb.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('cb.agency_id', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('cb.name', '%' . trim($aFilter['name']) . '%');
        }
        
        if ( !empty($aFilter['code']) ) {
            $where->equalTo('cb.code', trim($aFilter['code']));
        }
        
        if ( isset($aFilter['card_partner_id']) && (int)$aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('cb.card_partner_id', (int)$aFilter['card_partner_id']);
        }
        
        if ( isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0,1])) {
            $where->equalTo('cb.card_type', $aFilter['card_type']);
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3])) {
            $where->equalTo('cb.active_status', $aFilter['status']);
        }
        
        $select->where($where);
        
        $select->order('cb.created_at DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function lookupInfo($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_batch');
        
        $where = new Where();
        $where->equalTo('card_batch.is_deleted', 0);
        $where->equalTo('card_batch.company_id', $infoAccount['company_id']);
        
        if ( !empty($aFilter['name']) ) {
            $where->like('card_batch.name', '%' . trim($aFilter['name']) . '%');
        }
        
        if ( !empty($aFilter['code']) ) {
            $where->equalTo('card_batch.code', trim($aFilter['code']));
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
    
    
    public function isLockCard($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_info_islock_by_batch(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['batch_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['islock'], \PDO::PARAM_INT);
        
        $stmt->execute();
    }
    
    public function delete($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_batch_delete(?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['created_by'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['batch_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aFilter['notes'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
    }
}

