<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class VoucherTable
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
    
    public function getDataByToken($sCardToken)
    {
        if ( !empty($sCardToken) ) {
            $rowset = $this->tableGateway->select(['card_token' => $sCardToken]);
            $row = $rowset->current();
            return $row;
        }
    }
}

