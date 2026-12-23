<?php
namespace Application\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class ProvinceTable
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
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getList()
    {
        $select = new Select();
        $select->from('province');
        
        $where = new Where();
        $where->equalTo('status', 1);
        
        $select->where($where);
        
        $select->order('ordering ASC, name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getListByCompany($aFilter)
    {
        $select = new Select();
        $select->from('province');
        
        $where = new Where();
        $where->equalTo('status', 1);
        
        $where->expression(" FIND_IN_SET(id, (select `province_list` from company where `id` = ?)) ", $aFilter['company_id']);
        
        $select->where($where);
        
        $select->order('ordering ASC, name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getListByAgency($aFilter)
    {
        $select = new Select();
        $select->from('province');
        
        $where = new Where();
        $where->equalTo('status', 1);
        
        if ( isset($aFilter['super_admin']) && $aFilter['super_admin'] == 1 ) {
            $where->expression(" FIND_IN_SET(id, (select province_list from company where id = ?)) ", $aFilter['company_id']);
        }
        else {
            $where->expression(" FIND_IN_SET(id, (select province_list from agency where id = ?)) ", $aFilter['agency_id']);
        }
        
        $select->where($where);
        
        $select->order('ordering ASC, name ASC');
        
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function optionProvince()
    {
        $select = new Select();
        $select->from('province');
        
        $where = new Where();
        $where->equalTo('status', 1);
        
        $select->where($where);
        
        $select->order('ordering ASC, name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function fetchArray()
    {
        $select = new Select();
        $select->from('province');
        
        $where = new Where();
        $where->equalTo('status', 1);
        
        $select->where($where);
        
        $select->order('ordering ASC, name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
}

