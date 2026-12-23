<?php
namespace App\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class SettlementTable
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
    
    public function check($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call settlement_check(?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['staff_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(3, $aFilter['staff_name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $aFilter['settle_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(5, $aFilter['settle_type'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
    
    public function apply($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call settlement_apply(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['settlement_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
}

