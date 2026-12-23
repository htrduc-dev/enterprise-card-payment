<?php

namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class CardPartnerPaymentTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function add($aData)
    {
        $this->tableGateway->insert($aData);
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
    
    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'province_id'   => $aFilter['province_id'],
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(array('pay' => 'card_partner_payment'));
        
        $select->join(
            'card_partner',
            'pay.card_partner_id = card_partner.id',
            [
                'customer_name' => 'name',
                'customer_code'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['sta' => 'card_partner_statement'],
            'pay.statement_id = sta.id',
            [
                'contract_code'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agency1' => 'agency'],
            'pay.agency_id = agency1.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agency2' => 'agency'],
            'pay.process_by = agency2.id',
            array(
                'agency_process' => 'fullname'
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('pay.company_id', $infoAccount['company_id']);
        //$where->equalTo('pay.status', 1);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('pay.province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("pay.province_id", 99);
        }
        
        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('pay.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if (isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0) {
            $where->equalTo('sta.agency_followup', $aFilter['agency_id']);
        }

        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (pay.created_date BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }

        // $where->equalTo('card_partner.is_deleted', 0);

        $select->where($where);
        $select->order('pay.id DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
    public function payment($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_partner_add_payment(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['card_partner_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['statement_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $aData['amount'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $aData['pay_type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(7, $aData['amount_type'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(8, $aData['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(9, $aData['note'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(10, $aData['uuid_form'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
        return $aQueryData->current();
    }
    
    public function confirmPayment($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_partner_confirm_payment(?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['payment_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['notes'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
    }
    
    public function confirmPaymentAdjust($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_partner_confirm_payment_adjust(?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aData['payment_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aData['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(4, $aData['notes'], \PDO::PARAM_STR);
        
        $aQueryData = $stmt->execute();
    }
}
