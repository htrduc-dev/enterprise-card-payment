<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class CardPayTransTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $aData['status'] = 0;
        $aData['created_at'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function getData($id)
    {
        $rowset = $this->tableGateway->select(array('id' => $id));
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'id'                    => $aFilter['data_id'],
            'driver_company_id'     => $aFilter['driver_company_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getListHistoryByClient($aFilter)
    {
        $select = new Select();
        $select->columns(array(
            'card_number', 'card_name', 'card_mobile', 'card_type', 'trans_type',
            'taxi_id', 'taxi_code', 'taxi_serial',
            'driver_id', 'driver_phone', 'driver_name', 'driver_code',
            'trans_id', 'paid_amount', 'client_phone', 'created_at'
        ));
        $select->from(['log' => 'card_pay_trans']);
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $aFilter['company_id']);
        //$where->equalTo('log.client_phone', $aFilter['client_phone']);
        $where->equalTo('log.client_id', $aFilter['client_id']);
        
        
        $where->equalTo('log.status', 1);
        
        
        $select->where($where);
        
        $select->order('log.created_at DESC');
        $select->limit($aFilter['limit']);
        $select->offset($aFilter['offset']);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function finishTransaction($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_card_payment_finish(?)');
        $stmt->getResource()->bindParam(1, $aData['card_trans_id']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
    
    public function finishTransactionV2($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_card_payment_finish_v02(?)');
        $stmt->getResource()->bindParam(1, $aData['card_trans_id']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }

    public function finishTransactionPrepaid($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call p_card_payment_prepaid_finish(?)');
        $stmt->getResource()->bindParam(1, $aData['card_trans_id']);

        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
    
}

