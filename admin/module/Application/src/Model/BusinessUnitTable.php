<?php
namespace Application\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Application\MyLib\FormatDateMyLib;

class BusinessUnitTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, ['id' => $id]);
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
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['bu' => 'business_unit']);
        
        $select->join(
            'province',
            'bu.province_id = province.id',
            [
                'province_name' => 'name',
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('bu.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('bu.province_id', $aFilter['province_id']);
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $nest = $where->nest();
            $nest->like('bu.name', '%'.$aFilter['keyword'].'%');
            $nest->OR;
            $nest->like('bu.short_name', '%'.$aFilter['keyword'].'%');
            $nest->unnest();
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->like('bu.tax_code', '%'.$aFilter['tax_code'].'%');
        }
        
        if ( !empty($aFilter['address']) ) {
            $where->like('bu.address', '%'.$aFilter['address'].'%');
        }
        
        if ( isset($aFilter['status']) && $aFilter['status'] > -1 ) {
            $where->equalTo('bu.is_closed', $aFilter['status']);
        }
        
        if ( !empty($aFilter['from-created-date']) ) {
            $sDate  = FormatDateMyLib::filterToYDM($aFilter['from-created-date'], '00:00:00');
            $where->expression(" bu.created_at >= ? ", [$sDate]);
        }
        
        if ( !empty($aFilter['to-created-date']) ) {
            $sDate  = FormatDateMyLib::filterToYDM($aFilter['to-created-date'], '23:59:59');
            $where->expression(" bu.created_at <= ? ", [$sDate]);
        }
        
        if ( !empty($aFilter['from-closed-date']) ) {
            $sDate  = FormatDateMyLib::filterToYDM($aFilter['from-closed-date'], '00:00:00');
            $where->expression(" bu.closed_at >= ? ", [$sDate]);
        }
        
        if ( !empty($aFilter['to-closed-date']) ) {
            $sDate  = FormatDateMyLib::filterToYDM($aFilter['to-closed-date'], '23:59:59');
            $where->expression(" bu.closed_at <= ? ", [$sDate]);
        }
        
        $select->where($where);
        
        $select->order('bu.code ASC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        
        return $aResult;
    }
    
    public function getListProvince($aFilter)
    {
        $select = new Select();
        $select->from('province');
        
        $where = new Where();
        $where->equalTo('province.status', 1);
        
        $where->expression(" ( province.id NOT IN (SELECT province_id FROM business_unit WHERE is_deleted = 0 AND is_closed = 0 AND company_id = ?) ) ", [$aFilter['company_id']]);
        
        $select->where($where);
        
        $select->order('province.ordering ASC, province.name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function checkExistCode($aFilter)
    {
        $select = new Select();
        $select->from('business_unit');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('is_closed', 0);
        $where->equalTo('code', $aFilter['code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistTaxCode($aFilter)
    {
        $select = new Select();
        $select->from('business_unit');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('is_closed', 0);
        
        $where->equalTo('tax_code', $aFilter['tax_code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}

