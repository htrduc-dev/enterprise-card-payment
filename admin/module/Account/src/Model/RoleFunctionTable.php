<?php
namespace Account\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class RoleFunctionTable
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
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function updateInActive($iRoleId)
    {
        $iRoleId = (int)$iRoleId;
        if ( $iRoleId > 0 ) {
            $this->tableGateway->update(['is_active' => 0], ['role_id' => $iRoleId]);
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
            'role_id'       => $aFilter['role_id'],
            'function_id'   => $aFilter['function_id'],
            'is_active'     => 1,
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'role_id'       => $aFilter['role_id'],
            'function_id'   => $aFilter['function_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($aFilter = null)
    {
        $select = new Select();
        $select->from('role_function');
        
        $where = new Where();
        if ( isset($aFilter['is_active']) && in_array($aFilter['is_active'], [0,1]) ) {
            $where->equalTo('is_active', $aFilter['is_active']);
        }
        
        if ( isset($aFilter['role_id']) ) {
            $where->equalTo('role_id', $aFilter['role_id']);
        }
        
        $select->where($where);
        
        $select->order('id');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

