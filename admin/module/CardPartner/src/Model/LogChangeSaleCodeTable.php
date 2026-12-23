<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGateway;

class LogChangeSaleCodeTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call log_change_salecode_add(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['from_agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['to_agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['file'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(7, $aData['contract_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(8, $aData['note'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(9, $aData['table_list'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(10, $aData['created_by'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
    }
}

