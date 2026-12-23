<?php

namespace Account\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class CardPartnerTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    // -----------------------------------------------
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'province_id'   => $aFilter['province_id'],
            'id'            => $aFilter['id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    // -----------------------------------------------
    public function fetchAll()
    {
        return $this->tableGateway->select();
    }

    public function add($aData)
    {
        $aData['create_date'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }

    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }

    public function findByUsername($sUsername)
    {
        $rowset = $this->tableGateway->select(array('partner_username' => $sUsername));
        $row = $rowset->current();
        return $row;
    }

    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');

        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);

        $select->where($where);

        $select->order('create_date DESC');

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function checkExistUsername($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');

        $where = new Where();

        $where->expression("UPPER(username) = ?",  strtoupper($aFilter['username']));

        if (isset($aFilter['id']) && $aFilter['id'] > 0) {
            $where->notEqualTo('id', $aFilter['id']);
        }

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }

    public function FindExistUsername($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');

        $where = new Where();

        $where->equalTo('partner_username',  $aFilter['partner_username']);
        if (isset($aFilter['id']) && $aFilter['id'] > 0) {
            $where->equalTo('id', $aFilter['id']);
        }

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }

    public function checkExistPhone($aFilter)
    {
        $select = new Select();
        $select->from('agency');

        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('phone', $aFilter['phone']);

        if (isset($aFilter['id']) && $aFilter['id'] > 0) {
            $where->notEqualTo('id', $aFilter['id']);
        }

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }

    public function optionAgency($aFilter)
    {
        $select = new Select();
        $select->from('agency');

        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);
        $where->equalTo('status', 1);
        $where->equalTo('is_deleted', 0);


        $select->where($where);

        $select->order('fullname');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function findUserForgetPass($sUsername)
    {
        $select = new Select();
        $select->from('card_partner');
        $select->join(
            'agency',
            'agency.id = card_partner.agency_followup',
            array(
                'agency_flw_name' => 'fullname',
                'agency_flw_phone' => 'phone',
                'agency_flw_email' => 'email',
            ),
            $select::JOIN_LEFT
        );
        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.partner_username', $sUsername);
        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}
