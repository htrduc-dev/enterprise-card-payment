<?php
namespace Setting\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class DiscountDetailTable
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
            'id'            => $aFilter['discount_detail_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($aFilter)
    {
        $select = new Select();
        $select->from(['dcd' => 'discount_detail']);
        
        $select->join(
            'agency',
            'dcd.created_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'discount',
            'dcd.discount_id = discount.id',
            array(
                'name', 'type',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('dcd.company_id', $aFilter['company_id']);
        $where->equalTo('dcd.is_deleted', 0);
        
        if ( isset($aFilter['discount_id']) && $aFilter['discount_id'] > 0 ) {
            $where->equalTo('dcd.discount_id', $aFilter['discount_id']);
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0, 1]) ) {
            $where->equalTo('dcd.status', $aFilter['status']);
        }
        
        $select->where($where);
        $select->order('dcd.ordering ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

