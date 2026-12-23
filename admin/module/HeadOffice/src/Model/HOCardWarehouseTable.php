<?php

namespace HeadOffice\Model;

use Application\MyLib\FormatDateMyLib;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;

class HOCardWarehouseTable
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

    public function processImportData($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call card_warehouse_process(?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['warehouse_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['card_gift'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['number'], \PDO::PARAM_INT);

        $aQueryData = $stmt->execute();

        return $aQueryData->current();
    }

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['m' => 'card_warehouse']);

        $select->join(
            'agency',
            'm.created_by = agency.id',
            array(
                'agency_creator' => 'fullname',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('m.company_id', $infoAccount['company_id']);
        $where->equalTo('m.status', 1);

        if ( !empty($aFilter['name']) ) {
            $where->like('m.name', '%'. $aFilter['name'] .'%');
        }

        if ( !empty($aFilter['code']) ) {
            $where->like('m.code', '%'. $aFilter['code'] .'%');
        }

        if ( isset($aFilter['card_gift']) && in_array($aFilter['card_gift'], [0,1]) ) {
            $where->equalTo('m.card_gift', (int)$aFilter['card_gift']);
        }


        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (m.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }

        $select->where($where);

        $select->order('m.created_at DESC');

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

}