<?php
namespace HeadOffice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Application\MyLib\FormatDateMyLib;

class HOCardPartnerContractTable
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
            'id'                => $aFilter['contract_id']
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
        $select = new Select();
        $select->from(['cpc' => 'card_partner_contract']);
        
        $select->join(
            'province',
            'cpc.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'cpc.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cpc.company_id', $aFilter['company_id']);
        $where->equalTo('cpc.id', $aFilter['contract_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getDataView($aFilter)
    {
        $select = new Select();
        $select->from(['org' => 'card_partner_contract']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'org.card_partner_id = cp.id',
            array(
                'customer_name' => 'name',
                'customer_code',
                'address',
                'tax_code'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'discount',
            'org.discount_id = discount.id',
            array(
                'discount_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('org.company_id', $aFilter['company_id']);
        $where->equalTo('org.id', $aFilter['contract_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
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
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['cpc' => 'card_partner_contract']);
        
        $select->join(
            'province',
            'cpc.province_id = province.id',
            array(
                'province_name' => 'name',
                'province_code' => 'code',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'card_partner',
            'cpc.card_partner_id = card_partner.id',
            array(
                'customer_name' => 'name',
                'customer_code',
                'num_card_postpaid',
                'num_card_prepaid',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'cpc.agency_followup = agency.id',
            array(
                'agency_fullname' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cpc.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('cpc.province_id', $aFilter['province_id']);
        }
        
        if ( !empty($aFilter['contract_code']) ) {
            $where->like('cpc.code', '%'.$aFilter['contract_code'].'%');
        }
        
        if ( !empty($aFilter['customer_name']) ) {
            $where->like('card_partner.name', '%'.$aFilter['customer_name'].'%');
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->equalTo('card_partner.customer_code', $aFilter['customer_code']);
        }
        
        if ( isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0,1]) ) {
            $where->equalTo('cpc.card_type', $aFilter['card_type']);
        }
        
        if ( isset($aFilter['unblock_status']) && in_array($aFilter['unblock_status'], [0,1,2,3])) {
            $where->equalTo('cpc.unblock_status', $aFilter['unblock_status']);
        }
        
        if ( isset($aFilter['active_status']) && in_array($aFilter['active_status'], [0,1,2,3])) {
            $where->equalTo('cpc.active_status', $aFilter['active_status']);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('cpc.agency_followup', $aFilter['agency_id']);
        }
        
        if ( isset($aFilter['discount_id']) && $aFilter['discount_id'] > 0 ) {
            $where->equalTo('cpc.discount_id', $aFilter['discount_id']);
        }
        
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (cpc.process_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        $select->order('cpc.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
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

