<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class CompanyConfigTable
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
    
    public function getDataByCompany($iCompanyId)
    {
        $iCompanyId = (int)$iCompanyId;
        $rowset = $this->tableGateway->select(['company_id' => $iCompanyId]);
        $row = $rowset->current();
        return $row;
    }
}

