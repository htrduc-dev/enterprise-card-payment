<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Application\MyLib\FormatDateMyLib;

class HOCardInfoTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        
        $otherTable = new TableGateway('card_action_log', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function addLogStatus($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        
        $otherTable = new TableGateway('card_action_status', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $otherTable->lastInsertValue;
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
    
    public function updateByBatch($iCardPatchId, $aData)
    {
        $iCardPatchId = (int)$iCardPatchId;
        if ( $iCardPatchId > 0 ) {
            $this->tableGateway->update($aData, array('card_batch_id' => $iCardPatchId));
        }
    }
    
    public function updateActiveStatus($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_update_active_status(?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['created_by'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['card_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['status_new'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['action_type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(7, $aData['notes'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByToken($sToken)
    {
        $rowset = $this->tableGateway->select(['card_token' => $sToken]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByTokenV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_token' => $aFilter['card_token'],
            'company_id' => $aFilter['company_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'id'            => $aFilter['card_id'],
            'company_id'    => $aFilter['company_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV4($aFilter)
    {
        $select = new Select();
        $select->from(['ci' => 'card_info']);
        
        $select->join(
            'province',
            'ci.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'ci.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('ci.is_deleted', 0);
        $where->equalTo('ci.company_id', $aFilter['company_id']);
        $where->equalTo('ci.id', $aFilter['card_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $select->join(
            'province',
            'card_info.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('card_info.is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('province_id', $aFilter['province_id']);
        }
        
        $where->equalTo('card_type', $aFilter['card_type']);
        
        if ( !empty($aFilter['card_number']) ) {
            //$where->like($identifier, $like)
            $where->equalTo('card_suffix', $aFilter['card_number']);
        }
        
        if ( !empty($aFilter['card_name']) ) {
            $where->like('card_name', '%'. $aFilter['card_name'] .'%');
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->equalTo('customer_code', $aFilter['customer_code']);
        }
        
        if ( !empty($aFilter['contract_code']) ) {
            $where->equalTo('contract_code', $aFilter['contract_code']);
        }
        
        if ( isset($aFilter['active_status']) && in_array($aFilter['active_status'], [0,1,2,3])) {
            $where->equalTo('active_status', $aFilter['active_status']);
        }
        
        if ( isset($aFilter['unblock_status']) && in_array($aFilter['unblock_status'], [0,1,2,3])) {
            $where->equalTo('unblock_status', $aFilter['unblock_status']);
        }
        
        if ( isset($aFilter['card_class']) && in_array($aFilter['card_class'], [0,1])) {
            $where->equalTo('card_class', $aFilter['card_class']);
        }
        
        if ( isset($aFilter['source']) && in_array($aFilter['source'], [0,1,2])) {
            $where->equalTo('source', $aFilter['source']);
        }

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (create_date BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        $select->where($where);
        
        $select->order('create_date DESC');
        
     
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        
        return $aResult;
    }
    
    public function lookupInfo($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $where = new Where();
        $where->equalTo('card_info.is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        
        $where->equalTo('card_suffix', $aFilter['card_number']);
        
        $select->where($where);
        
        $select->order('create_date DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function searchCardPrepaid($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $where = new Where();
        $where->equalTo('card_info.is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }
        
        
        $where->equalTo('card_type', $aFilter['card_type']);
        
        if ( !empty($aFilter['card_number']) ) {
            $where->equalTo('card_suffix', trim($aFilter['card_number']));
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        }
        
        $select->where($where);
        
        $select->order('create_date DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function topupPrepaid($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_prepaid_topup(?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['province_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_id']);
        $stmt->getResource()->bindParam(4, $aFilter['balance']);
        $stmt->getResource()->bindParam(5, $aFilter['user_id']);
        $aQueryData = $stmt->execute();
    }
    
    public function validPayment($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_valid_payment(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['card_id']);
        $stmt->getResource()->bindParam(2, $aFilter['amount']);
        
        $aQueryData = $stmt->execute();
        
        return $aQueryData->current();
    }
    
    public function finishTrans($iCardPayTransd)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_payment_finish(?)');
        $stmt->getResource()->bindParam(1, $iCardPayTransd);
        
        $aQueryData = $stmt->execute();
        
        return $aQueryData->current();
    }
    
    public function updateNumberCardPartner($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_partner_update_number_card(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_type']);
        
        $aQueryData = $stmt->execute();
    }
    
    public function updateNumberCard($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_update_number(?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_batch_id']);
        $stmt->getResource()->bindParam(4, $aFilter['card_type']);
        
        $aQueryData = $stmt->execute();
    }
}

