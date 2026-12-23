<?php
namespace SynModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class DriverTable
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
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id' => $aFilter['company_id'],
            'driver_id_mlo' => $aFilter['driver_id'],
            
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id' => $aFilter['company_id'],
            'qr_data' => $aFilter['driver_qr'],
            
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV4($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'driver_code'   => $aFilter['driver_code'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByDriverCode($driverColde)
    {
        if ( !empty($driverColde) ) {
            $rowset = $this->tableGateway->select(['driver_code' => $driverColde]);
            $row = $rowset->current();
            return $row;
        }
    }
    
    public function getDataByDriverIdMlo($iDriverIdMlo)
    {
        $iDriverIdMlo = (int)$iDriverIdMlo;
        if ( $iDriverIdMlo > 0 ) {
            $rowset = $this->tableGateway->select(['driver_id_mlo' => $iDriverIdMlo]);
            $row = $rowset->current();
            return $row;
        }
        
    }
}

