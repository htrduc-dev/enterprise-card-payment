<?php
namespace Voucher\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class VoucherCampaignTable
{
    
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $aData['create_date'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        
        $otherTable = new TableGateway('voucher_action_log', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $otherTable->lastInsertValue;
    }
    
    public function addLogStatus($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        
        $otherTable = new TableGateway('voucher_action_status', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $otherTable->lastInsertValue;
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
        
        $stmt->prepare('call voucher_campaign_update_status(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['log_id'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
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
            'province_id'   => $aFilter['province_id'],
            'id'            => $aFilter['voucher_campaign_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('voucher_campaign');
        
        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('name', '%'.$aFilter['name'].'%');
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3])) {
            $where->equalTo('status', $aFilter['status']);
        }
        
        // if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
        //     $oFromDate = new \DateTime($aFilter['from-date']);
        //     $sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
        //     $oToDate = new \DateTime($aFilter['to-date']);
        //     $sToDate = $oToDate->format('Y-m-d') . " 23:59:59";
        //     $where->between('trip.time_start_go', $sFromDate, $sToDate);
        // }
        
        //$where->equalTo('card_partner.is_deleted', 0);
        $select->where($where);
        $select->order('create_date DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function getListPending($infoAccount, $aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call voucher_campaign_pending(?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $infoAccount['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $aFilter['status'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aFilter['page_size'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }
        return $aResult;
    }
    
    public function getListPendingV2($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('voucher_campaign');
        
        if ( isset($aFilter['status']) && $aFilter['status'] == 0 ) {
            $select->join(
                'agency',
                'voucher_campaign.agency_id = agency.id',
                array(
                    'agency_creator' => 'fullname',
                ),
                $select::JOIN_LEFT
            );
        }
        elseif ( $aFilter['status'] == 2 || $aFilter['status'] == 3 ) {
            $select->join(
                'agency',
                'voucher_campaign.process_by = agency.id',
                array(
                    'agency_name' => 'fullname',
                ),
                $select::JOIN_LEFT
            );
        }
        
        $where = new Where();
        $where->equalTo('voucher_campaign.company_id', $infoAccount['company_id']);
        $where->equalTo('voucher_campaign.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('voucher_campaign.agency_id', $infoAccount['id']);
        }
        
        $where->equalTo('voucher_campaign.status', $aFilter['status']);
        
        if ( !empty($aFilter['name']) ) {
            $where->like('voucher_campaign.name', '%'.$aFilter['name'].'%');
        }
        
        $select->where($where);
        $select->order('voucher_campaign.create_date DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function searchSelect($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('voucher_campaign');
        
        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('agency_id', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('name', '%'.$aFilter['keyword'].'%');
        }
        
        $select->where($where);
        
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('voucher_campaign');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3]) ) {
            $where->equalTo('status', $aFilter['status']);
        }
        
        $select->where($where);
        $select->order('create_date DESC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

