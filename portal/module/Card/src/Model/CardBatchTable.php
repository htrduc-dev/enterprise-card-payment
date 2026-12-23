<?php

namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class CardBatchTable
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
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'province_id'       => $aFilter['province_id'],
            'id'                => $aFilter['batch_id']

        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getDataIsPortal($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'            => $aFilter['company_id'],
            'province_id'           => $aFilter['province_id'],
            'card_partner_id'       => $aFilter['card_partner_id'],
            'card_type'             => $aFilter['card_type'],

            'portal'                    => 1,
            'is_deleted'                => 0,

        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_batch');

        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        $where->equalTo('card_type', $aFilter['card_type']);
        if (isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }

        if (!empty($aFilter['name'])) {
            $where->like('name', '%' . trim($aFilter['name']) . '%');
        }

        if (isset($aFilter['active_status']) && in_array($aFilter['active_status'], [0, 1, 2, 3])) {
            $where->equalTo('active_status', $aFilter['active_status']);
        }

        $select->where($where);

        $select->order('created_at DESC');

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('card_batch');

        $where = new Where();
        $where->equalTo('company_id',           $aFilter['company_id']);
        $where->equalTo('province_id',          $aFilter['province_id']);
        $where->equalTo('card_partner_id',      $aFilter['card_partner_id']);
        $where->equalTo('is_deleted',           0);

        if (isset($aFilter['card_type'])) {
            $where->equalTo('card_type', $aFilter['card_type']);
        }

        $select->where($where);
        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function getOptionFull($aFilter)
    {
        $select = new Select();
        $select->from('card_batch');

        $where = new Where();
        $where->equalTo('company_id',           $aFilter['company_id']);
        $where->equalTo('province_id',          $aFilter['province_id']);
        $where->equalTo('card_partner_id',      $aFilter['card_partner_id']);
        // $where->equalTo('is_deleted',           0);

        if (isset($aFilter['card_type'])) {
            $where->equalTo('card_type', $aFilter['card_type']);
        }

        $select->where($where);
        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}
