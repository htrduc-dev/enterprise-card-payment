<?php

namespace Base\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class PartnerDepartmentTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    // -------------------------------------------
    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('partner_department');

        $where = new Where();
        $where->equalTo('company_id',   $aFilter['company_id']);
        $where->equalTo('province_id',  $aFilter['province_id']);
        $where->equalTo('partner_id',   $aFilter['partner_id']);

        $select->where($where);
        $select->order('id DESC');

        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('partner_department');

        $where = new Where();
        $where->equalTo('company_id',   $aFilter['company_id']);
        $where->equalTo('province_id',  $aFilter['province_id']);
        $where->equalTo('partner_id',   $aFilter['partner_id']);
        $where->equalTo('status',       1);

        $select->where($where);
        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function getOptionFull($aFilter)
    {
        $select = new Select();
        $select->from('partner_department');

        $where = new Where();
        $where->equalTo('company_id',   $aFilter['company_id']);
        $where->equalTo('province_id',  $aFilter['province_id']);
        $where->equalTo('partner_id',   $aFilter['partner_id']);
        // $where->equalTo('status',       1);

        $select->where($where);
        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }

    public function add($aData)
    {
        $this->tableGateway->insert($aData);
    }

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'                    => $aFilter['company_id'],
            'province_id'                   => $aFilter['province_id'],
            'partner_id'                    => $aFilter['partner_id'],
            'id'                            => $aFilter['id']
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function findOneByName($value, $aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'province_id'       => $aFilter['province_id'],
            'partner_id'        => $aFilter['partner_id'],
            'name'              => $value
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }

    // -------------------------------------------

    public function getListInvoice($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_partner');

        $select->join(
            'agency',
            'card_partner.agency_followup = agency.id',
            array(
                'agency_fullname' => 'fullname',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('card_partner.company_id', $infoAccount['company_id']);
        $where->equalTo('card_partner.province_id', $infoAccount['province_id']);
        if (isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1) {
            $where->equalTo('card_partner.agency_id', $infoAccount['id']);
        }

        if (!empty($aFilter['name'])) {
            $where->like('name', '%' . $aFilter['name'] . '%');
        }

        if (!empty($aFilter['tax_code'])) {
            $where->equalTo('invoice_tax_code', $aFilter['tax_code']);
        }


        if ($aFilter['personal_type'] == 'enterprise') {
            $where->in('personal_type', [1, 4]);
        } elseif ($aFilter['personal_type'] == 'personal') {
            $where->in('personal_type', [2, 3]);
        }



        $where->equalTo('card_partner.is_deleted', 0);
        $select->where($where);
        $select->order('card_partner.create_date DESC');

        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
    }

    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }




    public function findOneByUsername($value)
    {
        $rowset = $this->tableGateway->select(['partner_username' => $value]);
        $row = $rowset->current();
        return $row;
    }



    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');

        $otherTable = new TableGateway('card_partner_action_log', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }



    public function optionAgency($aFilter)
    {
        $select = new Select();
        $select->columns(array(
            'id', 'fullname'
        ));
        $select->from('agency');
        $where = new Where();

        if (isset($aFilter['company_id']) && $aFilter['company_id'] > 0) {
            $where->equalTo('company_id', $aFilter['company_id']);
        }

        if (isset($aFilter['province_id']) && $aFilter['province_id'] > 0) {
            $where->equalTo('province_id', $aFilter['province_id']);
        }

        $select->where($where);
        $select->order('fullname ASC');

        $aData = $this->tableGateway->selectWith($select);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['fullname'];
        }
        return $aResult;
    }

    public function searchPartner($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');

        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('status', 1);

        if (isset($aFilter['company_id']) && $aFilter['company_id'] > 0) {
            $where->equalTo('company_id', $aFilter['company_id']);
        }

        if (isset($aFilter['province_id']) && $aFilter['province_id'] > 0) {
            $where->equalTo('province_id', $aFilter['province_id']);
        }

        if (!empty($aFilter['keyword'])) {
            $where->like('name', '%' . $aFilter['keyword'] . '%');
        }

        $select->where($where);
        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }

    public function updateStatus($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call card_partner_update_status(?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['status_step'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['created_by'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['notes'], \PDO::PARAM_STR);

        $aQueryData = $stmt->execute();
    }

    public function checkExistCode($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');

        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('customer_code', $aFilter['customer_code']);

        if (isset($aFilter['id']) && $aFilter['id'] > 0) {
            $where->notEqualTo('id', $aFilter['id']);
        }

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistName($value, $aFilter)
    {
        $select = new Select();
        $select->from('partner_department');
        
        $where = new Where();
        $where->equalTo('company_id',   $aFilter['company_id']);
        $where->equalTo('province_id',  $aFilter['province_id']);
        $where->equalTo('partner_id',   $aFilter['partner_id']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $where->equalTo('name', $value);
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}
