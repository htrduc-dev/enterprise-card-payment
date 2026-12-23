<?php
namespace BusinessData\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;
use Laminas\Paginator\Adapter\ArrayAdapter;

class CardPayTransBusDat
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
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $aResult = array();
        if ( isset($aFilter['limit_range_date']) && $aFilter['limit_range_date'] > 0 ) {
            $returnArr = [];
            $aResult = new Paginator(new ArrayAdapter($returnArr));
            
            return $aResult;
        }
        
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        /*
        $select->join(
            'card_partner',
            'log.card_partner_id = card_partner.id',
            array('card_partner_name' => 'name'),
            $select::JOIN_LEFT
            );
        
        $select->join(
            'card_batch',
            'log.card_batch_id = card_batch.id',
            array('card_batch_name' => 'name'),
            $select::JOIN_LEFT
            );

        */
        
        $where = new Where();
        $where->equalTo('log.status', 1);
        
        if ( $aFilter['method'] == 'two' ) {
            $where->equalTo('log.card_company_id', $infoAccount['company_id']);
            $where->equalTo('log.driver_company_id', $infoAccount['company_id']);
            
            $where->equalTo('log.card_province_id', $infoAccount['province_id']);
            $where->notEqualTo('log.driver_province_id', $infoAccount['province_id']);

            if ( isset($aFilter['driver_province_id']) && $aFilter['driver_province_id'] > 0 ) {
                $where->equalTo('log.driver_province_id', $aFilter['driver_province_id']);
            }
        }
        elseif ( $aFilter['method'] == 'three' ) {
            $where->equalTo('log.card_company_id', $infoAccount['company_id']);
            $where->equalTo('log.driver_company_id', $infoAccount['company_id']);
            
            $where->notEqualTo('log.card_province_id', $infoAccount['province_id']);
            $where->equalTo('log.driver_province_id', $infoAccount['province_id']);

            if ( isset($aFilter['card_province_id']) && $aFilter['card_province_id'] > 0 ) {
                $where->equalTo('log.card_province_id', $aFilter['card_province_id']);
            }
        }
        else {
            $where->equalTo('log.card_company_id', $infoAccount['company_id']);
            $where->equalTo('log.driver_company_id', $infoAccount['company_id']);
            
            $where->equalTo('log.card_province_id', $infoAccount['province_id']);
            $where->equalTo('log.driver_province_id', $infoAccount['province_id']);
        }
        
        
        
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('log.card_agency_id', $infoAccount['id']);
        }
        
        //$where->equalTo('log.card_type', $aFilter['card_type']);
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('log.card_number', '%'.$aFilter['card_number']);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if ( !empty($sFromDate) && !empty($sToDate) ) {
                $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('log.date_for_report DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
    }
    
}

