<?php
namespace Merchant\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class MerVoucherTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        if ( isset($aData['voucher_id']) ) {
            unset($aData['voucher_id']);
        }
        
        $aData['create_date']   = date('Y-m-d H:i:s');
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
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByToken($sCardToken)
    {
        if ( !empty($sCardToken) ) {
            $rowset = $this->tableGateway->select(['card_token' => $sCardToken]);
            $row = $rowset->current();
            return $row;
        }
    }
    
    public function getListByMerchant($aFilter)
    {
        $select = new Select();
        $select->from('voucher');
        
        $where = new Where();
        $where->equalTo('merchant_id', $aFilter['merchant_id']);
        $where->equalTo('campaign_id', $aFilter['campaign_id']);
        
        $select->order('create_date DESC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
}

