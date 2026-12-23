<?php
namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class CardPayTransTable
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
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $select->join(
            ['ci' => 'card_info'],
            'ci.id = log.card_id',
            [
                'card_token'
            ],
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $aFilter['company_id']);
        $where->equalTo('log.id', $aFilter['card_pay_trans_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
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
        $where->equalTo('log.card_province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('log.agency_id', $infoAccount['id']);
        }
        
        $where->equalTo('log.card_type', $aFilter['card_type']);
        
        if ( !empty($aFilter['card_number']) ) {
            //$where->equalTo('log.card_suffix', $aFilter['card_number']);
            $where->like('log.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('log.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['driver_name']) ) {
            $where->like('log.driver_name', '%' . $aFilter['driver_name'] . '%');
        }
        
        if ( isset($aFilter['amount']) && (int)$aFilter['amount'] > 0 ) {
            $oFilterNumber = new \Laminas\I18n\Filter\NumberFormat("en_US");
            $iAmount = $oFilterNumber->filter($aFilter['amount']);
            $where->equalTo('log.paid_amount', $iAmount);
        }
        
        if ( isset($aFilter['request_id']) && (int)$aFilter['request_id'] > 0 ) {
            $where->equalTo('log.trans_id', (int)$aFilter['request_id']);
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
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (log.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('log.created_at DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function getListStatement($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        //$where->equalTo('log.card_province_id', $infoAccount['province_id']);
        
        $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('log.status', 1);
        
        $oFromDate = new \DateTime($aFilter['from-date']);
        $sFromDate = $oFromDate->format('Y-m-d H:i:s');
        $oToDate = new \DateTime($aFilter['to-date']);
        $sToDate = $oToDate->format('Y-m-d H:i:s');
        $where->expression(" (log.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
        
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
    
    public function checkStatement($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call check_statement_card_trans(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['card_pay_trans_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        
        return $aQueryData->current();
    }
}

