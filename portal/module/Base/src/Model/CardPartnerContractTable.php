<?php

namespace Base\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class CardPartnerContractTable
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
            'company_id'            => $aFilter['company_id'],
            'province_id'           => $aFilter['province_id'],
            'card_partner_id'       => $aFilter['id'],
            'card_type'             => $aFilter['card_type']
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_partner_id'       => $aFilter['card_partner_id'],
            'code'                  => $aFilter['contract_code'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV4($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'            => $aFilter['company_id'],
            'card_partner_id'       => $aFilter['id'],
            'card_type'             => $aFilter['card_type'],
            'active_status'         => 1
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByCode($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'            => $aFilter['company_id'],
            'card_partner_id'       => $aFilter['card_partner_id'],
            'code'                  => $aFilter['code'],
            'card_type'             => $aFilter['card_type'],
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function add($aData)
    {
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

    public function updateStatus($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call cp_contract_update_status(?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['created_by'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['contract_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['status_new'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(7, $aData['notes'], \PDO::PARAM_STR);

        $aQueryData = $stmt->execute();
    }

    public function getList($aFilter)
    {
        $select = new Select();
        $select->from(['cpc' => 'card_partner_contract']);

        $select->join(
            'card_partner',
            'cpc.card_partner_id = card_partner.id',
            array(
                'customer_name' => 'name',
                'customer_code',
                'num_card_postpaid',
                'num_card_prepaid',
                'partner_debt'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'discount',
            'cpc.discount_id = discount.id',
            array(
                'discount_name' => 'name',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('cpc.company_id',       $aFilter['company_id']);
        $where->equalTo('cpc.card_partner_id',  $aFilter['card_partner_id']);
        $where->equalTo('cpc.active_status', 1);


        if (isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0, 1])) {
            $where->equalTo('cpc.card_type', $aFilter['card_type']);
        }

        if (isset($aFilter['unblock_status']) && in_array($aFilter['unblock_status'], [0, 1, 2])) {
            $where->equalTo('cpc.unblock_status', $aFilter['unblock_status']);
        }

        $select->where($where);
        $select->order('cpc.created_at DESC');

        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

   
}
