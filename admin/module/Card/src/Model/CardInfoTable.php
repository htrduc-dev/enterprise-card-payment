<?php
namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Application\MyLib\FormatDateMyLib;


class CardInfoTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $infoData = $this->getDataByToken($aData['card_token']);
        if ( isset($infoData['id']) ) {
            return 0;
        }
        
        $oDateIssued = new \DateTime($aData['issued_date']);
        if ( $oDateIssued ) {
            $aData['issued_month'] = (int)$oDateIssued->format('m');
            $aData['issued_year'] = (int)$oDateIssued->format('Y');
        }
        
        $oDateExpiry = new \DateTime($aData['expiry_date']);
        if ( $oDateExpiry ) {
            $aData['expiry_month'] = (int)$oDateExpiry->format('m');
            $aData['expiry_year'] = (int)$oDateExpiry->format('Y');
        }
        
        if ( isset($aData['card_id']) ) {
            unset($aData['card_id']);
        }
        
        
        $aData['unblock_status'] = 0;
        $aData['create_date'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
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
    
    public function updateByBatch($iCardBatchId, $aData)
    {
        $iCardBatchId = (int)$iCardBatchId;
        if ( $iCardBatchId > 0 ) {
            $this->tableGateway->update($aData, array('card_batch_id' => $iCardBatchId));
        }
    }
    
    public function updateByPartner($iCardPartnerId, $aData)
    {
        $iCardPartnerId = (int)$iCardPartnerId;
        if ( $iCardPartnerId > 0 ) {
            $this->tableGateway->update($aData, array('card_partner_id' => $iCardPartnerId));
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
    
    public function checkExistPhone($aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('mobile', $aFilter['mobile']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'id' => $aFilter['card_id'],
            'company_id' => $aFilter['company_id'],
            'province_id' => $aFilter['province_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }
        
        $where->equalTo('card_type', $aFilter['card_type']);
        
        if ( isset($aFilter['func']) && $aFilter['func'] == 'statusCreation' ) {
            $where->expression(" ( source != 1 ) ", []);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->equalTo('card_suffix', $aFilter['card_number']);
        }
        
        if ( !empty($aFilter['mobile']) ) {
            $where->equalTo('mobile', $aFilter['mobile']);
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
        
        if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (create_date BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('create_date DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function getListByBatch($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['ci' => 'card_info']);
        
        /*
        $select->join(
            'province',
            'cp.province_id = province.id',
            [
                'province_code'     => 'code',
                'province_name'     => 'name',
            ],
            $select::JOIN_LEFT
            );
        
        $select->join(
            ['a1' => 'agency'],
            'cp.agency_followup = a1.id',
            [
                'agency_name' => 'fullname',
            ],
            $select::JOIN_LEFT
        );
        */
        
        $where = new Where();
        $where->equalTo('ci.is_deleted', 0);
        $where->equalTo('ci.company_id', $infoAccount['company_id']);
        $where->equalTo('ci.card_batch_id', $aFilter['card_batch_id']);
        
        if ( isset($aFilter['active_status']) ) {
            $where->equalTo('ci.active_status', $aFilter['active_status']);
        }
        
        $select->where($where);
        $select->order('ci.create_date DESC');
        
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
    
    public function lookupInfo($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['cInf' => 'card_info']);
        
        $select->join(
            ['cPar' => 'card_partner'],
            'cInf.card_partner_id = cPar.id',
            array(
                'card_partner_name' => 'name',
                'contract_code_postpaid',
                'contract_code_prepaid',
                'partner_limit',
                'partner_debt'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'cInf.agency_id = agency.id',
            array('agency_fullname' => 'fullname'),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cInf.is_deleted', 0);
        $where->equalTo('cInf.company_id', $infoAccount['company_id']);
        
        
        if ( !empty($aFilter['card_number']) ) {
            //$where->equalTo('cInf.card_number', $aFilter['card_number']);
            $where->like('cInf.card_number', '%'. $aFilter['card_number'] .'%');
        }
        
        if ( !empty($aFilter['mobile']) ) {
            $where->equalTo('cInf.mobile', $aFilter['mobile']);
        }
        
        if ( !empty($aFilter['card_name']) ) {
            $where->like('cInf.card_name', '%'. $aFilter['card_name'] .'%');
        }
        
        $select->where($where);
        
        $select->order('cInf.create_date DESC');
        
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
    
    public function getDataCardBank($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_bank_get_data(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_type']);
        
        $aQueryData = $stmt->execute();
        
        return $aQueryData->current();
    }
   
    public function topupPrepaid($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_card_prepaid_topup(?, ?, ?, ?, ?)');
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
    
    public function finishTrans($iCardPayTransId)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_card_payment_finish(?)');
        $stmt->getResource()->bindParam(1, $iCardPayTransId);
        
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
    
    public function delete($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_info_delete(?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['created_by'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['card_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aFilter['notes'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
    }
    
    public function getAvailabilityLimit($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_info_availability_limit(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['card_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        return $aQueryData->current();
    }

    public function getListOld01()
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call card_info_list_old01()');

        $aQueryData = $stmt->execute();
        return $aQueryData;
    }
}

