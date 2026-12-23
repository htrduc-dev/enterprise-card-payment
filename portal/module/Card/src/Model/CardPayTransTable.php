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

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['pay' => 'card_pay_trans']);
        
        $select->join(
            'partner_staff',
            'partner_staff.id = pay.staff_id',
            [
                'staff_name' => 'name',
            ],
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('pay.card_company_id',          $infoAccount['company_id']);
        $where->equalTo('pay.card_province_id',         $infoAccount['province_id']);
        $where->equalTo('pay.status',                   1);
        $where->equalTo('pay.card_partner_id',          $infoAccount['id']);
        $where->equalTo('pay.card_type',                $aFilter['card_type']);

        if ( isset($aFilter['trans_id']) && $aFilter['trans_id'] > 0 ) {
            $where->expression(' pay.id = ? OR pay.trans_id = ? ', [$aFilter['trans_id'], $aFilter['trans_id']]);
        }

        if ( !empty($aFilter['card_number']) ) {
            $where->like('pay.card_number', '%' . $aFilter['card_number'] . '%');
        }

        if ( isset($aFilter['department_id']) && $aFilter['department_id'] > 0 ) {
            $where->equalTo('pay.department_id', $aFilter['department_id']);
        }

        if ( isset($aFilter['staff_id']) && $aFilter['staff_id'] > 0 ) {
            $where->equalTo('pay.staff_id', $aFilter['staff_id']);
        }
        
        if ( isset($aFilter['ref_no']) && $aFilter['ref_no'] > 0 ) {
            $where->equalTo('pay.ref_no', $aFilter['ref_no']);
        }

        if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if ( !empty($sFromDate) && !empty($sToDate) ) {
                $where->expression(" (pay.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }

        $select->where($where);
        $select->order('pay.created_at DESC');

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

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_company_id'           => $aFilter['company_id'],
            'card_province_id'          => $aFilter['province_id'],
            'card_partner_id'           => $aFilter['card_partner_id'],

            'card_type'                 => $aFilter['card_type'],
            'trans_id'                  => $aFilter['trans_id'],
        ]);

        $row = $rowset->current();

        return $row;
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
            $this->tableGateway->update($aData, array('id' => $id));
        }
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

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDate, $sToDate));

            }
        }
        
        $select->where($where);
        
        $select->order('log.date_for_report DESC');
        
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
    
    public function getListDetailStatement($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['log' => 'card_pay_trans']);
        
        $where = new Where();
        $where->equalTo('log.card_company_id', $infoAccount['company_id']);
        
        $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('log.status', 1);
        
        $sFromDate = $sToDate = '';
        if ( !empty($aFilter['date_range']) ) {
            $aDateRange = explode("::", $aFilter['date_range']);
            
            if ( !empty($aDateRange[0]) ) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
            }
            
            if ( !empty($aDateRange[1]) ) {
                $oToDate = new \DateTime($aDateRange[1]);
                $sToDate = $oToDate->format('Y-m-d H:i:s');
            }
        }
        else {
            if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
                $oFromDate = new \DateTime($aFilter['from-date']);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
                $oToDate = new \DateTime($aFilter['to-date']);
                $sToDate = $oToDate->format('Y-m-d H:i:s');
            }
        }
        if ( !empty($sFromDate) && !empty($sToDate) ) {
            $where->expression(" (log.date_for_report BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
        }
        
        $select->where($where);
        
        $select->order('log.card_name ASC, log.card_id ASC, log.date_for_report DESC');
        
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

    public function getOptionProvince($aFilter)
    {
        $select = new Select();
        $select->from('province');

        $where = new Where();

        $select->where($where);
        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}
