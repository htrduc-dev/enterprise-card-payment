<?php
namespace Setting\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class AttachedFileTable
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
    
    public function updateMulti($aData)
    {
        if ( isset($aData['object_id']) && $aData['object_id'] > 0 ) {
            $this->tableGateway->update(['object_id' => $aData['object_id']], [
                'company_id'        => $aData['company_id'],
                'created_by'        => $aData['created_by'],
                'object_id'         => 0,
                'object_table'      => $aData['object_table'],
                'session_id'        => $aData['session_id'],
            ]);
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
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('attached_file');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        
        if ( $aFilter['object_id'] > 0 ) {
            $where->equalTo('object_id', $aFilter['object_id']);
        }
        else {
            $where->equalTo('created_by', $infoAccount['id']);
            $where->equalTo('object_id', 0);
        }
        
        $where->equalTo('object_table', $aFilter['object_table']);
        
        $select->where($where);
        $select->order('created_at DESC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function getListV2($aFilter)
    {
        $select = new Select();
        $select->from('attached_file');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('object_id', $aFilter['object_id']);
        $where->equalTo('object_table', $aFilter['object_table']);
        
        $select->where($where);
        $select->order('created_at DESC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

