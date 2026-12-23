<?php
namespace Account\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class AgencyTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function fetchAll()
    {
        return $this->tableGateway->select();
    }
    
    public function add($aData)
    {
        $aData['create_date'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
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
            'id' => $aFilter['id'],
            'company_id' => $aFilter['company_id'],
            'province_id' => $aFilter['province_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function findByUsername($sUsername)
    {
        $rowset = $this->tableGateway->select(array('username' => $sUsername));
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($aFilter)
    {
        $select = new Select();
        $select->from(['a' => 'agency']);

        $select->join(
            'role',
            'a.role_id = role.id',
            array(
                'role_name' => 'name'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['b' => 'agency'],
            'a.created_user_id = b.id',
            array(
                'creator_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('a.is_deleted', 0);
        $where->equalTo('a.company_id', $aFilter['company_id']);
        $where->equalTo('a.province_id', $aFilter['province_id']);
        
        if ( isset($aFilter['role_id']) && $aFilter['role_id'] > 0 ) {
            $where->equalTo('a.role_id', $aFilter['role_id']);
        }
        
        if ( !empty($aFilter['username']) ) {
            $where->like('a.username', '%'. $aFilter['username'] .'%');
        }
        
        $select->where($where);
        
        $select->order('a.create_date DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function checkExistUsername($aFilter)
    {
        $select = new Select();
        $select->from('agency');
        
        $where = new Where();
        
        $where->expression("UPPER(username) = ?",  strtoupper($aFilter['username']) );
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistPhone($aFilter)
    {
        $select = new Select();
        $select->from('agency');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('phone', $aFilter['phone']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function optionAgency($aFilter)
    {
        $select = new Select();
        $select->from('agency');
        
        $select->join(
            'role',
            'agency.role_id = role.id',
            [
                'role_name' => 'name',
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('agency.is_deleted', 0);
        $where->equalTo('agency.company_id', $aFilter['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('agency.province_id', $aFilter['province_id']);
        }
        
        if ( isset($aFilter['is_sale']) && $aFilter['is_sale'] == 1 ) {
            $where->expression(" ( agency.role_id IN (SELECT `id` FROM role WHERE is_deleted = 0 AND `group` = 1) ) ", []);
        }
        
        if ( isset($aFilter['all_status']) && $aFilter['all_status'] == 1 ) {
            $where->greaterThan('agency.status', -1);
        }
        else {
            $where->equalTo('agency.status', 1);
        }
        
        $select->where($where);
        
        $select->order('agency.fullname');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function fetchArray($aFilter)
    {
        $select = new Select();
        $select->from('agency');
        
        $where = new Where();
        $where->equalTo('agency.company_id', $aFilter['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('agency.province_id', $aFilter['province_id']);
        }
        
        $where->equalTo('agency.status', 1);
        $where->equalTo('agency.is_deleted', 0);
        
        $select->where($where);
        
        $select->order('agency.fullname');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function searchSelectBra($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns(['id', 'username', 'fullname']);
        $select->from('agency');
        
        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        $where->equalTo('is_deleted', 0);
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('fullname', '%'.$aFilter['keyword'].'%');
        }
        
        $select->where($where);
        
        $select->order('fullname ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function searchSelectCom($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns(['id', 'username', 'fullname']);
        $select->from('agency');
        
        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('is_deleted', 0);
        
        $iHeadquarter = isset($infoAccount->headquarter) ? (int)$infoAccount->headquarter : 0;
        if ( $iHeadquarter == 0 ) {
            $where->equalTo('province_id', $infoAccount['province_id']);
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('fullname', '%'.$aFilter['keyword'].'%');
        }
        
        $select->where($where);
        
        $select->order('fullname ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function getNotify($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call admin_notify(?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aFilter['role_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        return $aQueryData->current();
    }
}

