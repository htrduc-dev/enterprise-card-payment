<?php

namespace Voucher\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Application\MyLib\FormatDateMyLib;

class VoucherTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function add($aData)
    {
        $infoData = $this->getDataByToken($aData['card_token']);
        if (isset($infoData['id'])) {
            return 0;
        }

        if (isset($aData['voucher_id'])) {
            unset($aData['voucher_id']);
        }

        $aData['create_date']   = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }

    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');

        $otherTable = new TableGateway('voucher_action_log', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }

    public function updateByCampaign($iCampaignId, $aData)
    {
        $iCampaignId = (int)$iCampaignId;
        if ($iCampaignId > 0) {
            $this->tableGateway->update($aData, array('campaign_id' => $iCampaignId));
        }
    }

    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }

    public function getDataByToken($sToken)
    {
        $rowset = $this->tableGateway->select(['card_token' => $sToken]);
        $row = $rowset->current();
        return $row;
    }

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'id' => $aFilter['voucher_id'],
            'company_id' => $aFilter['company_id'],
            'province_id' => $aFilter['province_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataBank($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call voucher_bank_get_data(?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['province_id']);
        
        $aQueryData = $stmt->execute();
        
        return $aQueryData->current();
    }

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('voucher');

        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if (isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }


        if (!empty($aFilter['card_number'])) {
            $where->equalTo('card_suffix', $aFilter['card_number']);
        }

        if (isset($aFilter['campaign_id']) && $aFilter['campaign_id'] > 0) {
            $where->equalTo('campaign_id', $aFilter['campaign_id']);
        }

        if (isset($aFilter['is_used']) && in_array($aFilter['is_used'], [0, 1])) {
            $where->equalTo('used', $aFilter['is_used']);
        }

        if (isset($aFilter['status']) && in_array($aFilter['status'], [0, 1])) {
            if ($aFilter['status'] == 1) {
                $where->equalTo('status', 1);
            } else {
                $where->notEqualTo('status', 1);
            }
        }

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (create_date BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        $select->where($where);

        $select->order('create_date DESC');

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function lookupInfo($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('voucher');

        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);

        $where->equalTo('card_suffix', $aFilter['card_number']);

        $select->where($where);

        $select->order('create_date DESC');

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }


    public function getReleased($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('voucher');

        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if (isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }

        $where->equalTo('campaign_id', $aFilter['campaign_id']);
        $where->equalTo('used', 0);

        if (!empty($aFilter['card_number'])) {
            $where->equalTo('card_suffix', $aFilter['card_number']);
        }

        $select->where($where);

        $select->order('create_date DESC');


        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}