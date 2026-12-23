<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class HOCPReqUpdTable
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
        $select->from(['a' => 'card_partner_req_upd']);
        
        $select->join(
            'province',
            'a.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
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
            ['agency2' => 'agency'],
            'a.process_by = agency2.id',
            array(
                'agency_process' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('a.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('a.province_id', $aFilter['province_id']);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('a.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if ( !empty($aFilter['customer_name']) ) {
            $where->like('card_partner.name', '%'.$aFilter['customer_name'].'%');
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->like('cpc.customer_code', '%'.$aFilter['customer_code'].'%');
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->like('card_partner.tax_code', '%'.$aFilter['tax_code'].'%');
        }
        
        // if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
        //     $oFromDate = new \DateTime($aFilter['from-date']);
        //     $sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
        //     $oToDate = new \DateTime($aFilter['to-date']);
        //     $sToDate = $oToDate->format('Y-m-d') . " 23:59:59";
        //     $where->between('trip.time_start_go', $sFromDate, $sToDate);
        // }
        
        
        $select->where($where);
        $select->order('a.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function getListByPartner($aFilter)
    {
        $select = new Select();
        $select->from(['a' => 'card_partner_req_upd']);
        
        $where = new Where();
        $where->equalTo('a.company_id', $aFilter['company_id']);
        $where->equalTo('a.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('a.status', 0);
        
        $select->where($where);
        $select->order('a.created_at DESC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
    public function checkPartnerPending($aFilter)
    {
        $select = new Select();
        $select->from(['a' => 'card_partner_req_upd']);
        
        $where = new Where();
        $where->equalTo('a.id', $aFilter['data_id']);
        $where->equalTo('a.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('a.status', 0);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}

