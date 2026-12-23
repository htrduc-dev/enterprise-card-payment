<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGateway;

class ImportContractDetailTable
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
        $this->tableGateway->insert($aData);
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function fetchData($aFilter)
    {
        $select = new Select();
        $select->from(['detail' => 'import_contract_detail']);
        
        $where = new Where();
        $where->equalTo('detail.company_id', $aFilter['company_id']);
        $where->equalTo('detail.import_id', $aFilter['import_id']);
        
        if ( isset($aFilter['valid_data']) && in_array($aFilter['valid_data'], [0, 1]) ) {
            $where->equalTo('detail.valid_data', $aFilter['valid_data']);
        }
        
        $select->where($where);
        $select->order('detail.id ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function checkExistContract($aFilter)
    {
        $select = new Select();
        $select->from('import_contract_detail');
        
        $where = new Where();
        $where->equalTo('import_id', $aFilter['import_id']);
        $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}

