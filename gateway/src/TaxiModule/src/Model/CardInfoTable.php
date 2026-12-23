<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class CardInfoTable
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
            'id'                => $aFilter['card_id'],
        ));
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call get_info_card(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['client_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_id']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getDataByToken($sCardToken)
    {
        if ( !empty($sCardToken) ) {
            $rowset = $this->tableGateway->select(['card_token' => $sCardToken]);
            $row = $rowset->current();
            return $row;
        }
    }
    
    public function validateToken($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_valid_token(?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id']);
        $stmt->getResource()->bindParam(2, $aData['card_id']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
    
    public function validatePayment($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_valid_payment(?, ?)');
        $stmt->getResource()->bindParam(1, $aData['card_id']);
        $stmt->getResource()->bindParam(2, $aData['amount']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
}

