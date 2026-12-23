<?php

namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\Sql\Expression;

class CardPartnerTable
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
            'company_id'    => $aFilter['company_id'],
            'province_id'   => $aFilter['province_id'],
            'id'            => $aFilter['card_partner_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['card_partner_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByCode($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'customer_code'     => $aFilter['customer_code'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataView($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $select->join(
            ['agn1' => 'agency'],
            'card_partner.agency_id = agn1.id',
            array(
                'agn_creator' => 'fullname',
            ),
            $select::JOIN_LEFT
            );
        
        $select->join(
            ['agn2' => 'agency'],
            'card_partner.agency_followup = agn2.id',
            array(
                'agn_followup' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        
        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $aFilter['company_id']);
        $where->equalTo('card_partner.id', $aFilter['card_partner_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getList($infoAccount, $aFilter)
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
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $infoAccount['company_id']);
        $where->equalTo('card_partner.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->nest()
                ->equalTo('card_partner.agency_id', $infoAccount['id'])
                ->OR
                ->equalTo('card_partner.agency_followup', $infoAccount['id'])
                ->unnest();
        }
        
        if ( isset($aFilter['type']) && in_array($aFilter['type'], [0,1,2,3,4]) ) {
            $where->equalTo('card_partner.partner_type', $aFilter['type']);
        }

        if ( !empty($aFilter['customer_name']) ) {
            $where->like('name', '%'.$aFilter['customer_name'].'%');
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->equalTo('customer_code', trim($aFilter['customer_code']));
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('tax_code', trim($aFilter['tax_code']));
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3])) {
            $where->equalTo('card_partner.status', $aFilter['status']);
        }
        
        if ( isset($aFilter['discount_id']) && $aFilter['discount_id'] > 0 ) {
            $where->equalTo('card_partner.discount_id', $aFilter['discount_id']);
        }

        // if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
        //     $oFromDate = new \DateTime($aFilter['from-date']);
        //     $sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
        //     $oToDate = new \DateTime($aFilter['to-date']);
        //     $sToDate = $oToDate->format('Y-m-d') . " 23:59:59";
        //     $where->between('trip.time_start_go', $sFromDate, $sToDate);
        // }

        
        $select->where($where);
        $select->order('card_partner.create_date DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function getListGlobal($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['cp' => 'card_partner']);
        
        $select->join(
            'province',
            'cp.province_id = province.id',
            array(
                'province_name' => 'name',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            'agency',
            'cp.agency_followup = agency.id',
            array(
                'agency_fullname' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cp.is_deleted', 0);
        $where->equalTo('cp.company_id', $infoAccount['company_id']);
        
        
        if ( isset($aFilter['status']) && $aFilter['status'] == 1 ) {
            $where->equalTo('cp.status', $aFilter['status']);
        }
        else {
            if ( in_array($aFilter['status'], [0,2,3]) ) {
     
                $where->equalTo('cp.province_id', $infoAccount['province_id']);
                $where->equalTo('cp.status', $aFilter['status']);
                
                if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
                    $where->expression(
                        ' (cp.agency_id = ? OR cp.agency_followup = ?) ', 
                        array($infoAccount['id'], $infoAccount['id'])
                    );
                }
            }
            else {
                if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
                    $where->expression(
                        '( (`cp`.`status` = 1 ) OR (`cp`.`province_id` = ? AND `cp`.`status` != 1 AND (cp.agency_id = ? OR cp.agency_followup = ?) ) )', 
                        array($infoAccount['province_id'], $infoAccount['id'], $infoAccount['id'])
                    );
                }
                else {
                    $where->expression(
                        '( (`cp`.`status` = 1 ) OR (`cp`.`province_id` = ? AND `cp`.`status` != 1) )', 
                        array($infoAccount['province_id'])
                    );
                }
            }
        }
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('cp.province_id', $aFilter['province_id']);
        }
        
        if ( isset($aFilter['type']) && in_array($aFilter['type'], [0,1,2,3,4]) ) {
            $where->equalTo('cp.partner_type', $aFilter['type']);
        }
        
        if ( !empty($aFilter['customer_name']) ) {
            $where->like('cp.name', '%'.$aFilter['customer_name'].'%');
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->equalTo('cp.customer_code', trim($aFilter['customer_code']));
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('cp.tax_code', trim($aFilter['tax_code']));
        }
        
        if ( isset($aFilter['discount_id']) && $aFilter['discount_id'] > 0 ) {
            $where->equalTo('cp.discount_id', $aFilter['discount_id']);
        }
        
        if ( isset($aFilter['import_id']) && $aFilter['import_id'] > 0 ) {
            $where->equalTo('cp.import_id', $aFilter['import_id']);
        }
        
        $select->where($where);
        $select->order('cp.create_date DESC');

        /*
        if ( $infoAccount['username'] == 'htduc-head' ) {
            echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); 
            exit();
        }
        */
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
            return $aResult;
        }
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function getListPending($infoAccount, $aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_customer_status_list(?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $infoAccount['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['customer_name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $aFilter['customer_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(5, $aFilter['tax_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(6, $aFilter['type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(7, $aFilter['status'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(8, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(9, $aFilter['page_size'], \PDO::PARAM_INT);
        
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
        $select->from(['cp' => 'card_partner']);
        
        if ( isset($aFilter['status']) && $aFilter['status'] == 0 ) {
            $select->join(
                'agency',
                'cp.agency_id = agency.id',
                array(
                    'agency_creator' => 'fullname',
                ),
                $select::JOIN_LEFT
            );
        }
        elseif ( $aFilter['status'] == 2 || $aFilter['status'] == 3 ) {
            $select->join(
                'agency',
                'cp.process_by = agency.id',
                array(
                    'agency_name' => 'fullname',
                ),
                $select::JOIN_LEFT
            );
        }
        
        $where = new Where();
        $where->equalTo('cp.is_deleted', 0);
        $where->equalTo('cp.company_id', $infoAccount['company_id']);
        $where->equalTo('cp.province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->nest()
                ->equalTo('cp.agency_id', $infoAccount['id'])
                ->OR
                ->equalTo('cp.agency_followup', $infoAccount['id'])
                ->unnest();
        }
        
        if ( isset($aFilter['type']) && in_array($aFilter['type'], [0,1,2,3,4]) ) {
            $where->equalTo('cp.partner_type', $aFilter['type']);
        }
        
        if ( !empty($aFilter['customer_name']) ) {
            $where->like('cp.name', '%'.$aFilter['customer_name'].'%');
        }
        
        if ( !empty($aFilter['customer_code']) ) {
            $where->equalTo('cp.customer_code', trim($aFilter['customer_code']));
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('cp.tax_code', trim($aFilter['tax_code']));
        }
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2,3])) {
            $where->equalTo('cp.status', $aFilter['status']);
        }
        
        if ( isset($aFilter['discount_id']) && $aFilter['discount_id'] > 0 ) {
            $where->equalTo('cp.discount_id', $aFilter['discount_id']);
        }
        
        $select->where($where);
        $select->order('cp.create_date DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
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
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('card_partner.agency_id', $infoAccount['id']);
        }
        
        if ( !empty($aFilter['name']) ) {
            $where->like('name', '%'.$aFilter['name'].'%');
        }
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('invoice_tax_code', $aFilter['tax_code']);
        }
        
        
        
        $where->equalTo('card_partner.is_deleted', 0);
        $select->where($where);
        $select->order('card_partner.create_date DESC');
        
        $aResult = array();
        if ( $aFilter['act'] == 2 ) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
    }
    
    public function getListByImport($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['cp' => 'card_partner']);
        
        $select->join(
            'province',
            'cp.province_id = province.id',
            [
                'province_code'     => 'code',
                'province_name'     => 'name',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['a1' => 'agency'],
            'cp.agency_followup = a1.id',
            [
                'agency_name' => 'fullname',
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('cp.is_deleted', 0);
        $where->equalTo('cp.company_id', $infoAccount['company_id']);
        $where->equalTo('cp.import_id', $aFilter['import_id']);
        
        if ( isset($aFilter['status']) ) {
            $where->equalTo('cp.status', $aFilter['status']);
        }
        
        $select->where($where);
        $select->order('cp.create_date DESC');
        
        $aResult = array();
        if ( $aFilter['act'] == 2 ) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
    }

    
    public function getDataByContractCode($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);
        
        $where->NEST
            ->equalTo('contract_code_postpaid', $aFilter['contract_code'])
            ->OR
            ->equalTo('contract_code_prepaid', $aFilter['contract_code'])
            ->UNNEST;
        
        $select->where($where);
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
        
    }

    public function findOneByUsername($value)
    {
        $rowset = $this->tableGateway->select(['partner_username' => $value]);
        $row = $rowset->current();
        return $row;
    }

    public function add($aData)
    {
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        
        $otherTable = new TableGateway('card_partner_action_log', $this->tableGateway->getAdapter());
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
    
    public function updateStatusByImport($iImportId, $iOldStatus, $aDataUpdate)
    {
        $iImportId = (int)$iImportId;
        if ($iImportId > 0) {
            $this->tableGateway->update(
                $aDataUpdate, 
                [
                    'import_id' => $iImportId,
                    'status' => $iOldStatus
                ]
            );
        }
    }
    
    public function searchPartner($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns([
            'id', 'name', 'customer_code', 'tax_code', 'agency_followup',
            'partner_type', 'balance', 'partner_debt', 'partner_limit',
            'contract_code_postpaid', 'contract_code_prepaid',
        ]);
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->nest()
                ->equalTo('agency_id', $infoAccount['id'])
                ->OR
                ->equalTo('agency_followup', $infoAccount['id'])
                ->unnest();
        }
        
        if ( isset($aFilter['status']) && $aFilter['status'] == -1 ) {
            $where->equalTo('is_deleted', 0);
        }
        else {
            $where->equalTo('is_deleted', 0);
            $where->equalTo('status', 1);
        }
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('province_id', $aFilter['province_id']);
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('name', '%'.$aFilter['keyword'].'%');
        }
        
        if ( !empty($aFilter['func']) && $aFilter['func'] == 'add-card' ) {
            if ( isset($aFilter['card_type']) ) {
                if ( $aFilter['card_type'] == 0 ) {
                    $where->equalTo('contract_postpaid_status', 1);
                }
                elseif ( $aFilter['card_type'] == 1 ) {
                    $where->equalTo('contract_prepaid_status', 1);
                }
            }
        }
        
        $select->where($where);
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function searchPartnerCard($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns([
            'id', 'name', 'customer_code', 'tax_code', 'agency_followup',
            'partner_type', 'balance', 'partner_debt', 'partner_limit',
            'contract_code_postpaid', 'contract_code_prepaid',
        ]);
        $select->from(['main' => 'card_partner']);
        
        $select->join(
            ['cpc' => 'card_partner_contract'],
            'main.id = cpc.card_partner_id',
            [
                'contract_code'     => 'code',
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('main.company_id', $infoAccount['company_id']);
        $where->equalTo('main.is_deleted', 0);
        $where->equalTo('main.status', 1);
        
        $where->equalTo('cpc.company_id', $infoAccount['company_id']);
        $where->equalTo('cpc.is_deleted', 0);
        $where->equalTo('cpc.active_status', 1);
        $where->equalTo('cpc.unblock_status', 1);
        
        if ( isset($aFilter['card_type']) && in_array($aFilter['card_type'], [0, 1]) ) {
            $where->equalTo('cpc.card_type', $aFilter['card_type']);
        }
        
        
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('cpc.agency_followup', $infoAccount['id']);
        }
        
        
        if ( !empty($aFilter['keyword']) ) {
            if ( isset($aFilter['ver']) && $aFilter['ver'] == 2 ) {
                $where->nest()
                    ->like('main.name', '%'.$aFilter['keyword'].'%')
                    ->OR
                    ->like('main.customer_code', '%'.$aFilter['keyword'].'%')
                    ->OR
                    ->like('main.contract_code_postpaid', '%'.$aFilter['keyword'].'%')
                    ->unnest();
            }
            else {
                $where->like('main.name', '%'.$aFilter['keyword'].'%');
            }
        }
        
        
        $select->where($where);
        $select->order('main.name ASC');
        $select->limit(300);
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function searchSelect($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns([
            'id', 'name', 'customer_code', 'tax_code', 'agency_followup',
            'partner_type', 'balance', 'partner_debt', 'partner_limit',
            'contract_code_postpaid', 'contract_code_prepaid',
        ]);
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('status', 1);
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('province_id', $infoAccount['province_id']);
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->nest()
                ->equalTo('agency_id', $infoAccount['id'])
                ->OR
                ->equalTo('agency_followup', $infoAccount['id'])
                ->unnest();
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('name', '%'.$aFilter['keyword'].'%');
        }
        
        $select->where($where);
        
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function searchPublish($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns([
            'id', 'name', 'customer_code', 'tax_code', 'agency_followup',
            'partner_type', 'balance', 'partner_debt', 'partner_limit',
            'contract_code_postpaid', 'contract_code_prepaid',
        ]);
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('status', 1);
        $where->equalTo('company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['parent_id']) && $aFilter['parent_id'] >= 0 ) {
            $where->equalTo('parent_id', $aFilter['parent_id']);
        }
        
        if ( !empty($aFilter['keyword']) ) {
            $where->like('name', '%'.$aFilter['keyword'].'%');
        }
        
        $select->where($where);
        
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    
    public function searchPartnerV1($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->columns([
            'id', 'name', 'customer_code', 'tax_code', 'agency_followup',
            'partner_type', 'balance', 'partner_debt', 'partner_limit',
            'contract_code_postpaid', 'contract_code_prepaid',
        ]);
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('status', 1);
        $where->equalTo('company_id', $infoAccount['company_id']);
        
        if ( !empty($aFilter['keyword']) ) {
            $where->nest()
            ->like('name', '%'.$aFilter['keyword'].'%')
            ->OR
            ->like('customer_code', '%'.$aFilter['keyword'].'%')
            ->OR
            ->like('contract_code_postpaid', '%'.$aFilter['keyword'].'%')
            ->unnest();
        }
        
        $select->where($where);
        
        $select->order('name ASC');
        $select->limit(30);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('status', 1);
        
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('province_id', $aFilter['province_id']);
        
        $select->where($where);
        $select->order('name ASC');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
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
    
    
    public function payment($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call p_card_partner_refill(?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['amount'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['pay_type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(7, $aData['uuid_form'], \PDO::PARAM_STR);
        
        
        $aQueryData = $stmt->execute();
    }
    
    public function checkExistCode($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('customer_code', $aFilter['customer_code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistTaxCode($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('tax_code', $aFilter['tax_code']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkExistCodeType($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        
        if ( $aFilter['partner_type'] == 1 ) {
            $where->equalTo('partner_cmt', $aFilter['partner_code_type']);
        }
        else {
            $where->equalTo('tax_code', $aFilter['partner_code_type']);
        }
        
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function generateCode($aFilter)
    {
        $select = new Select();
        $select->columns([
            'total_partner'                 => new Expression(' SUM(1)' ),
        ]);
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);        
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        $infoData = $aResult->current();
        
        $iNumberCode = $infoData['total_partner'] + 1;
        
        $sResult = 'CUS' . str_pad($iNumberCode, 6, '0', STR_PAD_LEFT);
        
        $aFilterCheck = array(
            'company_id'        => $aFilter['company_id'],
            'customer_code'     => $sResult
        );
        $infoCheckData = $this->checkExistCode($aFilterCheck);
        if ( isset($infoCheckData['id']) ) {
            $iNumberCode = $iNumberCode + 1;
            $sResult = 'CUS' . str_pad($iNumberCode, 6, '0', STR_PAD_LEFT);
        }
        
        return $sResult;
    }
    
}
