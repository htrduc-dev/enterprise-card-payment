<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class PartnerStaffTable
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
            'company_id'    => $aFilter['company_id'],
            'partner_id'    => $aFilter['card_partner_id'],
            'mobile'        => $aFilter['card_mobile'],
            'status'        => 1,
        ));
        $row = $rowset->current();
        return $row;
    }
}

