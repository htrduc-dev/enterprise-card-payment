<?php
namespace TransportMana\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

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
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'taxi_code'         => $aFilter['taxi_code'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getInfoTrans($aFilter)
    {
        $select = new Select();
        $select->columns(array('taxi_id' => 'id', '*'));
        $select->from('taxi');
        
        $select->join(
            'driver',
            'taxi.driver_id = driver.driver_id_mlo',
            array(
                'driver_id' => 'id',
                'driver_phone' => 'phone',
                'driver_fullname' => 'fullname',
                'driver_code' => 'driver_code',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('taxi.company_id', $aFilter['company_id']);
        $where->equalTo('taxi.taxi_code', $aFilter['taxi_code']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('taxi.province_id', $aFilter['province_id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('taxi');
        
        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        
        if ( !empty($aFilter['taxi_code']) ) {
            $where->equalTo('taxi_code', $aFilter['taxi_code']);
        }
        
        if ( !empty($aFilter['taxi_serial']) ) {
            $where->equalTo('taxi_serial', $aFilter['taxi_serial']);
        }

        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (modidated_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('modidated_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
}

