<?php

namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Application\MyLib\FormatDateMyLib;

class CardInfoTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    // --------------------------------------------

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');

        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('card_partner_id', $infoAccount['id']);
        $where->equalTo('card_type', $aFilter['card_type']);
        
        //$where->expression(' IF( source = 0, active_status = 1, active_status > -1 ) ', []);
        
        if (!empty($aFilter['department_id'])) {
            $where->equalTo('department_id', $aFilter['department_id']);
        }
        if (!empty($aFilter['card_number'])) {
            $where->like('card_number', '%' . $aFilter['card_number'] . '%');
        }
        if (!empty($aFilter['mobile'])) {
            $where->like('mobile', '%' . $aFilter['mobile'] . '%');
        }
        if (!empty($aFilter['card_name'])) {
            $where->like('card_name', '%' . $aFilter['card_name'] . '%');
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
        
        /*
        if ( isset($_GET['te']) && $_GET['te'] == 15 ) {
            echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql());
            exit();
        }
        */
        
        $aResult = array();

        if (!empty($aFilter['excel']) && $aFilter['excel'] == 'excel') {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }

        return $aResult;
    }

    public function getListByMobile($aFilter)
    {
        $select = new Select();
        $select->from('card_info');

        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id',           $aFilter['company_id']);
        $where->equalTo('province_id',          $aFilter['province_id']);
        $where->equalTo('card_partner_id',      $aFilter['card_partner_id']);
        $where->equalTo('mobile',               $aFilter['mobile']);

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }
    
    public function getListByStaff($aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id',           $aFilter['company_id']);
        $where->equalTo('province_id',          $aFilter['province_id']);
        $where->equalTo('card_partner_id',      $aFilter['card_partner_id']);
        $where->equalTo('staff_id',             $aFilter['staff_id']);
        //$where->notEqualTo('active_status',     4);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'        => $aFilter['company_id'],
            'province_id'       => $aFilter['province_id'],
            'card_partner_id'   => $aFilter['card_partner_id'],
            'id'                => $aFilter['id'],
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call portal_get_card_info(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_id']);
        
        $aQueryData = $stmt->execute();
        
        return $aQueryData->current();
    }
    
    public function add($aData)
    {
        $oDateIssued = new \DateTime($aData['issued_date']);
        if ($oDateIssued) {
            $aData['issued_month'] = (int)$oDateIssued->format('m');
            $aData['issued_year'] = (int)$oDateIssued->format('Y');
        }

        $oDateExpiry = new \DateTime($aData['expiry_date']);
        if ($oDateExpiry) {
            $aData['expiry_month'] = (int)$oDateExpiry->format('m');
            $aData['expiry_year'] = (int)$oDateExpiry->format('Y');
        }

        $aData['create_date'] = date('Y-m-d H:i:s');

        // echo "<pre>";
        // print_r($aData);
        // echo "</pre>";
        // exit();

        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {

            if (isset($aData['expiry_date'])) {
                $oDateExpiry = new \DateTime($aData['expiry_date']);
                $aData['expiry_date']       = $oDateExpiry->format('Y-m-d');
                $aData['expiry_month']      = (int)$oDateExpiry->format('m');
                $aData['expiry_year']       = (int)$oDateExpiry->format('Y');
            }
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }

    public function findOneByPhone($value, $aFilter)
    {
        $rowset = $this->tableGateway->select([
            'is_deleted'        => 0,
            'company_id'        => $aFilter['company_id'],
            'province_id'       => $aFilter['province_id'],
            'card_partner_id'   => $aFilter['card_partner_id'],
            'card_type'         => $aFilter['card_type'],
            'mobile'            => $value
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataCardBank($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call card_bank_get_data(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_type']);
        
        $aQueryData = $stmt->execute();

        return $aQueryData->current();
    }
    // --------------------------------------------



    public function addLogAction($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');

        $otherTable = new TableGateway('card_action_log', $this->tableGateway->getAdapter());
        $otherTable->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }



    public function updateByBatch($iCardPatchId, $aData)
    {
        $iCardPatchId = (int)$iCardPatchId;
        if ($iCardPatchId > 0) {
            $this->tableGateway->update($aData, array('card_batch_id' => $iCardPatchId));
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

    public function getDataByTokenV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'card_token' => $aFilter['card_token'],
            'company_id' => $aFilter['company_id'],
        ]);
        $row = $rowset->current();
        return $row;
    }





    public function lookupInfo($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');

        $where = new Where();
        $where->equalTo('company_id', $infoAccount['company_id']);

        $where->equalTo('card_suffix', $aFilter['card_number']);

        $select->where($where);

        $select->order('create_date DESC');

        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function searchCardPrepaid($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_info');

        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $infoAccount['company_id']);
        $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('card_type', $aFilter['card_type']);

        if ( isset($aFilter['card_gift']) && in_array( $aFilter['card_gift'], [0, 1]) ) {
            $where->equalTo('card_gift', $aFilter['card_gift']);
        }

        if ( !empty($aFilter['card_number']) ) {
            $where->equalTo('card_suffix', trim($aFilter['card_number']));
        }


        $select->where($where);

        $select->order('create_date DESC');

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->toArray();
    }

    public function topupPrepaid($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call card_prepaid_topup(?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['province_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_id']);
        $stmt->getResource()->bindParam(4, $aFilter['balance']);
        $stmt->getResource()->bindParam(5, $aFilter['user_id']);
        $aQueryData = $stmt->execute();
    }

    public function updateNumberCardPartner($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();

        $stmt->prepare('call portal_card_partner_update_number_card(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_type']);

        $aQueryData = $stmt->execute();
    }
    
    public function updateNumberCard($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_update_number(?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id']);
        $stmt->getResource()->bindParam(2, $aFilter['card_partner_id']);
        $stmt->getResource()->bindParam(3, $aFilter['card_batch_id']);
        $stmt->getResource()->bindParam(4, $aFilter['card_type']);
        
        $aQueryData = $stmt->execute();
    }
    
    public function checkExistMobile($aFilter)
    {
        $select = new Select();
        $select->from('card_info');
        
        $where = new Where();
        $where->equalTo('is_deleted', 0);
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('card_type', $aFilter['card_type']);
        
        $where->notEqualTo('unblock_status', 2);
        
        $where->equalTo('mobile', $aFilter['mobile']);
        
        if ( isset($aFilter['id']) && $aFilter['id'] > 0 ) {
            $where->notEqualTo('id', $aFilter['id']);
        }
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
}
