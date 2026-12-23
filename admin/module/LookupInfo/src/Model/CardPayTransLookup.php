<?php
namespace LookupInfo\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;


class CardPayTransLookup
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getList($infoAccount, $aFilter)
    {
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
         
         $select->join(
         'agency',
         'log.created_by = agency.id',
         array('agency_fullname' => 'fullname'),
         $select::JOIN_LEFT
         );
         */
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        
        $where->nest()
            ->equalTo('log.card_province_id', $infoAccount['province_id'])
            ->OR
            ->equalTo('log.driver_province_id', $infoAccount['province_id'])
            ->unnest();

        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('log.card_agency_id', $infoAccount['id']);
        }
        
        if ( isset($aFilter['trans_id']) && $aFilter['trans_id'] > 0 ) {
            $where->equalTo('log.id', (int)$aFilter['trans_id']);
        }
        
        if ( isset($aFilter['request_id']) && $aFilter['request_id'] > 0 ) {
            $where->equalTo('log.trans_id', (int)$aFilter['request_id']);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('log.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('log.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['driver_code']) ) {
            $where->equalTo('log.driver_code', $aFilter['driver_code']);
        }
        
        if ( !empty($aFilter['taxi_code']) ) {
            $where->equalTo('log.taxi_code', $aFilter['taxi_code']);
        }
        
        if ( !empty($aFilter['driver_name']) ) {
            $where->like('log.driver_name', '%' . $aFilter['driver_name'] . '%');
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2]) ) {
            $where->equalTo('log.status', (int)$aFilter['status']);
        }
        
        if ( isset($aFilter['payment_type']) && in_array($aFilter['payment_type'], [1,2]) ) {
            if ( $aFilter['payment_type'] == 1 ) {
                $where->expression("log.status > 0 AND log.paid_amount > 0", []);
            }
            else {
                $where->expression("log.status > 0 AND log.paid_amount < 0", []);
            }
        }
        
        if ( isset($aFilter['trans_type']) && $aFilter['trans_type'] > 0 ) {
            $where->equalTo('log.trans_type', (int)$aFilter['trans_type']);
        }
        
        if ( isset($aFilter['amount']) && (int)$aFilter['amount'] > 0 ) {
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $iAmount = $oFilterNumber->filter($aFilter['amount']);
            $where->equalTo('log.paid_amount', $iAmount);
        }
        
        if ( isset($aFilter['card_batch_id']) && $aFilter['card_batch_id'] > 0 ) {
            $where->equalTo('log.card_batch_id', $aFilter['card_batch_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        }
        
        $sRefNo = trim($aFilter['ref_no']);
        if ( !empty($sRefNo) ) {
            $iTransId = (int)$aFilter['ref_no'];
            if ( $iTransId > 0 ) {
                $where->nest()
                    ->like('log.ref_no', '%' . $sRefNo . '%')
                    ->OR
                    ->equalTo('log.id', $iTransId)
                    ->unnest();
            }
            else {
                $where->like('log.ref_no', '%' . $sRefNo . '%');
            }
        }
        
        if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
            //$oFromDate = new \DateTime($aFilter['from-date']);
            //$sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
            //$oToDate = new \DateTime($aFilter['to-date']);
            //$sToDate = $oToDate->format('Y-m-d') . " 23:59:59";
            
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if ( !empty($sFromDate) && !empty($sToDate) ) {
                $where->expression(" (log.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('log.created_at DESC');
        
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
}

