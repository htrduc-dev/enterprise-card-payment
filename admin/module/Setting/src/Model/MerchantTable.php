<?php
namespace Setting\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class MerchantTable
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
            'id'            => $aFilter['merchant_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('merchant');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function checkExistCode($aFilter)
    {
        $select = new Select();
        $select->from('merchant');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('merchant_code', $aFilter['merchant_code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('merchant');
        
        $where = new Where();
        
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('status', 1);
        
        $select->where($where);
        $select->order('name');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

