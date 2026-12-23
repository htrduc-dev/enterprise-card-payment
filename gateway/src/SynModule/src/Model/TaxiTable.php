<?php
namespace SynModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class TaxiTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        $aData['modidated_at'] = date('Y-m-d H:i:s');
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

    public function getDataBySerial($taxiSerial)
    {
        if ( !empty($taxiSerial) ) {
            $rowset = $this->tableGateway->select(['taxi_serial' => $taxiSerial]);
            $row = $rowset->current();
            return $row;
        }
    }
    
    public function getDataByTaxiIdMlo($iTaxiIdMlo)
    {
        $iTaxiIdMlo = (int)$iTaxiIdMlo;
        if ( $iTaxiIdMlo > 0 ) {
            $rowset = $this->tableGateway->select(['taxi_id_mlo' => $iTaxiIdMlo]);
            $row = $rowset->current();
            return $row;
        }
        
    }
    
    public function getDataByTaxiCode($sTaxiCode)
    {
        if ( !empty($sTaxiCode) ) {
            $rowset = $this->tableGateway->select(['taxi_code' => $sTaxiCode]);
            $row = $rowset->current();
            return $row;
        }
    }
}

