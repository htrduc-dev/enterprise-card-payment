<?php
namespace Account\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class RoleTable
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
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        return $rowset->current();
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
            $this->tableGateway->update($aData, ['id' => $id]);
        }
    }
    
    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('role');
        
        $select->join(
            'agency',
            'role.created_by = agency.id',
            array(
                'agency_creator' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('role.is_deleted', 0);
        $where->equalTo('role.type', 1);
        
        $where->expression('(role.company_id = 0 OR role.company_id = ?)', [$aFilter['company_id']]);
        
        $select->where($where);
        $select->order('role.ordering ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getOption($aFilter)
    {
        $iLevel = 0;
        if ( isset($aFilter['role_id']) ) {
            $infoRole = $this->getData($aFilter['role_id']);
            $iLevel = isset($infoRole['level']) ? $infoRole['level'] : 0;
        }
        
        
        $select = new Select();
        $select->from('role');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        
        
        $where->expression('(company_id = 0 OR company_id = ?)', [$aFilter['company_id']]);
        
        if ( isset($aFilter['super_admin']) && $aFilter['super_admin'] == 1 ) {
            $where->equalTo('type', 1);
        }
        else {
            if ( isset($aFilter['lead_group']) && $aFilter['lead_group'] == 1 ) {
                $where->equalTo('type', 1);
            }
            else {
                $where->equalTo('type', 1);
                $where->lessThan('level', $iLevel);
            }
        }
        
        $select->where($where);
        $select->order('ordering ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getOptionAll($aFilter)
    {
        $iLevel = 0;
        if ( isset($aFilter['role_id']) ) {
            $infoRole = $this->getData($aFilter['role_id']);
            $iLevel = isset($infoRole['level']) ? $infoRole['level'] : 0;
        }
        
        $select = new Select();
        $select->from('role');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        
        $where->expression('(company_id = 0 OR company_id = ?)', [$aFilter['company_id']]);
        $where->equalTo('type', 1);
        
        $select->where($where);
        $select->order('ordering ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

