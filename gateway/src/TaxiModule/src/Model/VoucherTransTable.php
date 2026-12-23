<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class VoucherTransTable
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
    
    public function getData($id)
    {
        $rowset = $this->tableGateway->select(array('id' => $id));
        $row = $rowset->current();
        return $row;
    }
    
    public function getListHistoryByClient($aFilter)
    {
        $select = new Select();
        $select->columns(array(
            'card_number', 'card_name', 'card_mobile', 'card_type',
            'taxi_id', 'taxi_code', 'taxi_serial',
            'driver_id', 'driver_phone', 'driver_name', 'driver_code',
            'trans_id', 'paid_amount', 'client_phone', 'created_at'
        ));
        $select->from(['log' => 'card_pay_trans']);
        
        /*
         $select->join(
         'card_partner',
         'log.card_partner_id = card_partner.id',
         array('card_partner_name' => 'name'),
         $select::JOIN_LEFT
         );
         
         $select->join(
         'card_batch',
         'log.card_batch_id = card_batch.id',
         array('card_batch_name' => 'name'),
         $select::JOIN_LEFT
         );
         
         $select->join(
         'agency',
         'log.created_by = agency.id',
         array('agency_fullname' => 'fullname'),
         $select::JOIN_LEFT
         );
         */
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $aFilter['company_id']);
        $where->equalTo('log.client_phone', $aFilter['client_phone']);
        
        /*
         $where->equalTo('log.card_type', $aFilter['card_type']);
         
         if ( !empty($aFilter['card_number']) ) {
         
         }
         
         if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
         $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
         }
         
         if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
         $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
         }
         */
        
        
        $select->where($where);
        
        $select->order('log.created_at DESC');
        $select->limit($aFilter['limit']);
        $select->offset($aFilter['offset']);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function validateCheck($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call voucher_valid_trans(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['request_id']);
        $stmt->getResource()->bindParam(3, $aFilter['voucher_id']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
    
    public function finishTransaction($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call voucher_trans_finish(?)');
        $stmt->getResource()->bindParam(1, $aData['trans_id']);
        
        $stmt->execute();
    }
}

