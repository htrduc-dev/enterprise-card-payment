<?php

namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;


class AgencyReport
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

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('agency');
        
        $select->join(
            'province',
            'agency.province_id = province.id',
            array(
                'province_name' => 'name',
                'province_code' => 'code',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'role',
            'agency.role_id = role.id',
            array(
                'role_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agencyCreator' => 'agency'],
            'agency.created_user_id = agencyCreator.id',
            array(
                'creator_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('agency.is_deleted', 0);
        $where->equalTo('agency.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('agency.province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo('agency.province_id', 99);
        }

        if (isset($aFilter['role_id']) && $aFilter['role_id'] > 0) {
            $where->equalTo('agency.role_id', $aFilter['role_id']);
        }

        if (isset($aFilter['status']) && $aFilter['status'] >= 0) {
            $where->equalTo('agency.status', $aFilter['status']);
        }
        
        if ( !empty($aFilter['fullname']) ) {
            $where->like('agency.fullname', '%' . trim($aFilter['fullname']) . '%');
        }

        if (!empty($aFilter['username'])) {
            $where->like('agency.username', '%' . trim($aFilter['username']) . '%');
        }

        $select->where($where);

        $select->order('agency.create_date DESC');

        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }

        return $aResult;
    }
}