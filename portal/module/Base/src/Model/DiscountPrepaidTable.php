<?php

namespace Base\Model;

use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\TableGateway\TableGatewayInterface;

class DiscountPrepaidTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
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
            'id'            => $aFilter['discount_prepaid_id']
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('discount_prepaid');

        $where = new Where();

        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('status', 1);


        $select->where($where);
        $select->order('ordering');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function getListDetail($aFilter)
    {

        $select = new Select();
        $select->from(['m' => 'discount_prepaid_detail']);

        $select->join(
            'agency',
            'm.created_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );

        $select->join(
            'discount_prepaid',
            'm.discount_prepaid_id = discount_prepaid.id',
            array(
                'name', 'type',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('m.company_id', $aFilter['company_id']);
        $where->equalTo('m.is_deleted', 0);

        if ( isset($aFilter['discount_prepaid_id']) && $aFilter['discount_prepaid_id'] > 0 ) {
            $where->equalTo('m.discount_prepaid_id', $aFilter['discount_prepaid_id']);
        }

        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0, 1]) ) {
            $where->equalTo('m.status', $aFilter['status']);
        }

        $select->where($where);
        $select->order('m.ordering ASC');

        $dbDetail = new TableGateway('discount_prepaid_detail', $this->tableGateway->getAdapter());
        $aResult = $dbDetail->selectWith($select);
        return $aResult;
    }
}