<?php

namespace Account\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class CardPartnerPaymentTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('card_partner_payment');

        $where = new Where();
        $where->equalTo('company_id',           $aFilter['company_id']);
        $where->equalTo('province_id',          $aFilter['province_id']);
        $where->equalTo('card_partner_id',      $aFilter['card_partner_id']);
        $where->equalTo('status',      1);

        if (isset($aFilter['pay_type']) && $aFilter['pay_type'] > -1) {
            $where->equalTo('pay_type',  $aFilter['pay_type']);
        }

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->between('process_at', $sFromDate, $sToDate);
            }
        }

        $select->where($where);
        $select->order('process_at DESC, created_date DESC');

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function add($aData)
    {
        $this->tableGateway->insert($aData);
        $lastInsertValue = $this->tableGateway->lastInsertValue;

        $rowset         = $this->tableGateway->select($lastInsertValue);
        $row            = $rowset->current();
        return $row;
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
}
