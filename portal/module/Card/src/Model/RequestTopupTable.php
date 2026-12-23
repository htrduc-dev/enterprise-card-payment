<?php

namespace Card\Model;

use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\Sql\Expression;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class RequestTopupTable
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
        $rowset = $this->tableGateway->select([
            'company_id' => $aFilter['company_id'],
            'province_id' => $aFilter['province_id'],
            'id' => $aFilter['data_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getDataView($aFilter)
    {
        $select = new Select();
        $select->from(['m' => 'request_topup']);

        /*
        $select->join(
            ['cp' => 'card_partner'],
            'm.card_partner_id = cp.id',
            array(
                'card_partner_name' => 'name',
                'card_partner_code' => 'customer_code',
                'card_partner_phone' => 'tel',
                'card_partner_email' => 'email'
            ),
            $select::JOIN_LEFT
        );
        */

        $select->join(
            'discount_prepaid',
            'm.discount_prepaid_id = discount_prepaid.id',
            array(
                'discount_prepaid_name' => 'name',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('m.company_id', $aFilter['company_id']);
        $where->equalTo('m.province_id', $aFilter['province_id']);
        $where->equalTo('m.id', $aFilter['data_id']);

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
        $select->from(['m' => 'request_topup']);

        $select->join(
            'discount_prepaid',
            'm.discount_prepaid_id = discount_prepaid.id',
            array(
                'discount_prepaid_name' => 'name',
            ),
            $select::JOIN_LEFT
        );


        $where = new Where();
        $where->equalTo('m.is_deleted', 0);
        $where->equalTo('m.company_id', $infoAccount['company_id']);
        $where->equalTo('m.card_partner_id', (int)$infoAccount['id']);

        $where->equalTo('m.request_from', 2);

        if ( !empty($aFilter['code']) ) {
            $where->equalTo('m.code', trim($aFilter['code']));
        }


        if ( isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0,1])) {
            $where->equalTo('m.card_type', $aFilter['card_type']);
        }

        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3])) {
            $where->equalTo('m.status', $aFilter['status']);
        }

        $select->where($where);

        $select->order('m.created_at DESC');


        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();


        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    

    public function generateCode($aFilter)
    {
        $select = new Select();
        $select->columns([
            'total_data'                 => new Expression(' SUM(1)' ),
        ]);
        $select->from('request_topup');

        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);

        $where->expression(' YEAR(created_at) = YEAR(CURDATE()) ', []);

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        $infoData = $aResult->current();

        $iNumberCode = $infoData['total_data'] + 1;

        $sResult = str_pad($iNumberCode, 5, '0', STR_PAD_LEFT);

        return $sResult;
    }

    public function addDetail($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');

        $dbDetail = new TableGateway('request_topup_detail', $this->tableGateway->getAdapter());
        $dbDetail->insert($aData);
    }

    public function getListDetail($aFilter)
    {

        $select = new Select();
        $select->from(['m' => 'request_topup_detail']);

        $select->join(
            'card_info',
            'm.card_id = card_info.id',
            array(
                'card_number' => 'card_number',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('m.company_id', $aFilter['company_id']);
        $where->equalTo('m.request_topup_id', $aFilter['request_topup_id']);

        $select->where($where);

        $dbDetail = new TableGateway('request_topup_detail', $this->tableGateway->getAdapter());
        $aResult = $dbDetail->selectWith($select);
        return $aResult;
    }
}