<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class ClientCardTable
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
        $rowset = $this->tableGateway->select(array(
            'company_id'        => $aFilter['company_id'],
            'client_phone'      => $aFilter['client_phone'],
            'card_id'           => $aFilter['card_id'],
            'is_deleted'        => 0,
        ));
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select(array(
            'company_id'        => $aFilter['company_id'],
            'client_id'         => $aFilter['client_id'],
            'card_id'           => $aFilter['card_id'],
            'is_deleted'        => 0,
        ));
        $row = $rowset->current();
        return $row;
    }
    
    public function add($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        $aData['modified_at'] = date('Y-m-d H:i:s');
        
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function checkExist($aFilter)
    {
        $rowset = $this->tableGateway->select(array(
            'company_id'        => $aFilter['company_id'],
            'client_phone'      => $aFilter['client_phone'],
            'card_id'           => $aFilter['card_id'],
            'is_deleted'        => 0,
        ));
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($aFilter)
    {
        /*
        $select = new Select();
        $select->from('client_card');
        
        $select->join(
            'card_info',
            'client_card.card_id = card_info.id',
            [
                'card_pin', 'card_limit', 'balance',
                'card_type', 'card_name', 'issued_date', 'expiry_date',
                'unblock_status'
            ],
            'left'
        );
        
        $select->join(
            'card_partner',
            'client_card.card_partner_id = card_partner.id',
            array('company_name' => 'name'),
            'left'
        );
        
        $where = new Where();
        $where->equalTo('client_card.is_deleted', 0);
        $where->equalTo('client_card.company_id', $aFilter['company_id']);
        $where->equalTo('client_card.client_phone', $aFilter['client_phone']);
        
        $select->where($where);
        
        $select->order('client_card.id desc');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
        */
        
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_card_list_f_clientid(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['client_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        
        return $aResult;
    }
    

}

