<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class HOVoucherTransTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['log' => 'voucher_trans']);
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        
        //$where->equalTo('log.card_province_id', $infoAccount['province_id']);
        
        
        if ( !empty($aFilter['taxi_code']) ) {
            $where->equalTo('log.taxi_code', $aFilter['taxi_code']);
        }
        
        if ( !empty($aFilter['taxi_serial']) ) {
            $where->equalTo('log.taxi_serial', $aFilter['taxi_serial']);
        }
        
        if ( !empty($aFilter['driver_code']) ) {
            $where->equalTo('log.driver_code', $aFilter['driver_code']);
        }
        
        if ( isset($aFilter['card_province_id']) && $aFilter['card_province_id'] > 0 ) {
            $where->equalTo('log.card_province_id', $aFilter['card_province_id']);
        }
        
        if ( isset($aFilter['driver_province_id']) && $aFilter['driver_province_id'] > 0 ) {
            $where->equalTo('log.driver_province_id', $aFilter['driver_province_id']);
        }

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (log.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('log.created_at DESC');
        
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
}

