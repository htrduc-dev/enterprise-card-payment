<?php
namespace Application\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class DashboardStatisticModel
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
    
    public function getCurrentDashboard($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call dashboard_statistic(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['province_id']);
        
        $aResult = $stmt->execute()->current();
        return $aResult;
    }
    
    public function getCurrentDashboardv02($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call dashboard_statistic_v02(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['province_id']);
        $stmt->getResource()->bindParam(3, $aFilter['agency_id']);
        
        $aResult = $stmt->execute()->current();
        return $aResult;
    }
    
}

