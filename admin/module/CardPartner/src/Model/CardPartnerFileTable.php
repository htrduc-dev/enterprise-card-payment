<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class CardPartnerFileTable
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
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'id'                => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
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
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['file' => 'card_partner_file']);
        
        $where = new Where();
        $where->equalTo('file.company_id', $infoAccount['company_id']);
        $where->equalTo('file.is_deleted', 0);
        
        $where->equalTo('file.card_partner_id', $aFilter['card_partner_id']);
       
        
        $select->where($where);
        $select->order('file.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function fetchData($aFilter)
    {
        $select = new Select();
        $select->from(['file' => 'card_partner_file']);
        
        $where = new Where();
        $where->equalTo('file.company_id', $aFilter['company_id']);
        $where->equalTo('file.is_deleted', 0);
        
        $where->equalTo('file.card_partner_id', $aFilter['card_partner_id']);
        
        if ( isset($aFilter['contract_id']) && $aFilter['contract_id'] > 0 ) {
            $where->equalTo('file.contract_id', $aFilter['contract_id']);
        }
        
        
        $select->where($where);
        $select->order('file.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

