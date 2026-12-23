<?php
namespace Account\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class FunctionsTable
{
    private $tableGateway;
    private $type = 1;
    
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
            'controller' => $aFilter['controller'],
            'action' => $aFilter['action'],
            'type' => $this->type,
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount)
    {
        $select = new Select();
        $select->from('functions');
        
        $where = new Where();
        $where->equalTo('is_active', 1);
        $where->equalTo('type', $this->type);
        
        if ( isset($infoAccount->super_admin) && $infoAccount->super_admin == 1 ) {
            $where->expression(' (super_admin = 0 OR super_admin = 1) ', []);
        }
        else {
            $where->equalTo('super_admin', 0);
        }
        
        $select->where($where);
        
        $select->order('parent_id ASC, ordering ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getListMenu($aFilter)
    {
        $select = new Select();
        $select->from('functions');
        
        
        $where = new Where();
        $where->equalTo('functions.is_active', 1);
        $where->equalTo('functions.is_menu', 1);
        $where->equalTo('functions.type', $this->type);
        
        if ( $aFilter['super_admin'] != 1 ) {
            $where->expression(" ( functions.id IN (select function_id from role_function where is_active = 1 AND role_id = ?) ) ", array($aFilter['role_id']));
        }
        
        $select->where($where);
        
        $select->order('parent_id ASC, ordering ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
}

