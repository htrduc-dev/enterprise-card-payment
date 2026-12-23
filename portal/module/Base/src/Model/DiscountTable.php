<?php
namespace Base\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class DiscountTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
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
        if ($id > 0) {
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
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['discount_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('discount');
        
        $select->join(
            'agency',
            'discount.created_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('discount.company_id', $aFilter['company_id']);
        
        $select->where($where);
        $select->order('discount.ordering');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getListDetail($aFilter)
    {
        $select = new Select();
        $select->from('discount_detail');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('is_deleted', 0);
        $where->equalTo('discount_id', $aFilter['discount_id']);
        
        $select->where($where);
        $select->order('ordering ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('discount');
        
        $where = new Where();
        
        $where->equalTo('company_id', $aFilter['company_id']);
        //$where->equalTo('province_id', $aFilter['province_id']);
        
        $select->where($where);
        $select->order('ordering');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

