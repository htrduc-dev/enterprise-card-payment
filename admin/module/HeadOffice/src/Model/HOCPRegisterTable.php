<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class HOCPRegisterTable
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
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'province_id'       => $aFilter['province_id'],
            'id'                => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_partner_id'       => $aFilter['card_partner_id'],
            'code'                  => $aFilter['contract_code'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function add($aData)
    {
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getList($infoAccount, $aFilter)
    {
        
        $select = new Select();
        $select->from(['cpr' => 'card_partner_reg_inf']);
        
        $select->join(
            'province',
            'cpr.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'cpr.agency_id = agency.id',
            array(
                'agency_fullname' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cpr.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('cpr.province_id', $aFilter['province_id']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('cpr.name', '%'.$aFilter['name'].'%');
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1], true) ) {
            $where->equalTo('cpr.status', $aFilter['status']);
        }
        
        
        $select->where($where);
        $select->order('cpr.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
}

