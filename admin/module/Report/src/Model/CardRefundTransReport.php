<?php
namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class CardRefundTransReport
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_company_id'    => $aFilter['company_id'],
            'card_province_id'   => $aFilter['province_id'],
            'id'                 => $aFilter['id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_company_id'       => $aFilter['company_id'],
            'driver_province_id'    => $aFilter['province_id'],
            'id'                    => $aFilter['id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['cRef' => 'card_refund_trans']);
        
        $select->join(
            'province',
            'cRef.driver_province_id = province.id',
            [
                'province_name' => 'name',
                'province_code' => 'code'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'cRef.created_by = agency.id',
            array('created_fullname' => 'fullname'),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cRef.card_company_id', $infoAccount['company_id']);
        //$where->equalTo('cRef.driver_province_id', $infoAccount['province_id']);
        
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('cRef.driver_province_id', $aFilter['province_id']);
        }
        
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('cRef.card_number', '%'. $aFilter['card_number']);
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2]) ) {
            $where->equalTo('cRef.status', $aFilter['status']);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('cRef.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('cRef.card_partner_id', $aFilter['card_partner_id']);
        }
        
        
        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (cRef.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        
        $select->where($where);
        
        $select->order('cRef.created_at DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
   
   
}

