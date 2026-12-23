<?php

namespace Base\Model;

use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGatewayInterface;

class DiscountPrepaidClientTable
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

    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['discount_id']
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('discount');

        $select->join(
            'agency',
            'discount.created_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('discount.company_id', $aFilter['company_id']);

        $select->where($where);
        $select->order('discount.ordering');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function getListDetail($aFilter)
    {
        $select = new Select();
        $select->from('discount_detail');

        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('is_deleted', 0);
        $where->equalTo('discount_id', $aFilter['discount_id']);

        $select->where($where);
        $select->order('ordering ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from(['m' => 'discount_prepaid_client']);

        $select->join(
            'discount_prepaid',
            'm.discount_prepaid_id = discount_prepaid.id',
            array(
                'name'
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('m.status', 1);
        $where->equalTo('m.company_id', $aFilter['company_id']);

        if ( $aFilter['type'] == 2 ) {
            $where->equalTo('m.type', 2);
            $where->equalTo('m.card_partner_id', $aFilter['card_partner_id']);
        }
        else {
            $where->equalTo('m.type', 1);
        }


        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}