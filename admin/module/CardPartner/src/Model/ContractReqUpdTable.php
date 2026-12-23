<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class ContractReqUpdTable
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
            'company_id'        => $aFilter['company_id'],
            'province_id'       => $aFilter['province_id'],
            'id'                => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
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
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['a' => 'contract_req_upd']);
        
        $select->join(
            'card_partner',
            'a.card_partner_id = card_partner.id',
            array(
                'customer_name' => 'name',
                'customer_code',
                'num_card_postpaid',
                'num_card_prepaid',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agency1' => 'agency'],
            'a.created_by = agency1.id',
            array(
                'agency_creator' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agency2' => 'agency'],
            'a.handled_by = agency2.id',
            array(
                'agency_handler' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('a.company_id', $infoAccount['company_id']);
        $where->equalTo('a.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('a.created_by', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['contract_code']) ) {            
            $where->equalTo('a.contract_code', trim($aFilter['contract_code']));
        }
        
        if ( in_array($aFilter['status'], [0, 1, 2]) ) {
            $where->equalTo('a.status', $aFilter['status']);
        }
        
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $oFromDate = new \DateTime($aFilter['from-date']);
            $sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
            $oToDate = new \DateTime($aFilter['to-date']);
            $sToDate = $oToDate->format('Y-m-d') . " 23:59:59";
            $where->between('a.created_at', $sFromDate, $sToDate);
        }
        
        
        $select->where($where);
        $select->order('a.created_at DESC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function checkPartnerPending($aFilter)
    {
        $select = new Select();
        $select->from(['a' => 'contract_req_upd']);
        
        $where = new Where();
        $where->equalTo('a.id', $aFilter['data_id']);
        $where->equalTo('a.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('a.status', 0);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkDataV3($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['a' => 'contract_req_upd']);
        
        $where = new Where();
        $where->equalTo('a.company_id', $infoAccount['company_id']);
        $where->equalTo('a.province_id', $infoAccount['province_id']);
        $where->equalTo('a.contract_id', $aFilter['contract_id']);
        
        if ( isset($aFilter['status']) ) {
            $where->equalTo('a.status', $aFilter['status']);
        }
        
        if ( isset($aFilter['data_id']) && $aFilter['data_id'] > 0 ) {
            $where->notEqualTo('a.id', $aFilter['data_id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}

