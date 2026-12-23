<?php

namespace Base\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\Sql\Expression;

class CardPartnerStatementTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(array('sta' => 'card_partner_statement'));
        
        $select->join(
            'invoice',
            new Expression('(sta.id = invoice.statement_id AND invoice.status = ?)', [1]),
            [
                'invoice_no',
                'invoice_fkey'
            ],
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('sta.company_id', $infoAccount['company_id']);
        $where->equalTo('sta.province_id', $infoAccount['province_id']);
        $where->equalTo('sta.card_partner_id', $aFilter['card_partner_id']);
        $where->greaterThan('sta.amount_total', 0);

        if (isset($aFilter['status']) && in_array($aFilter['status'], [0, 1, 2])) {
            $where->equalTo('sta.status', $aFilter['status']);
        }

        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);

            if (!empty($aDateRange[0])) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('Y-m-d H:i:s');
                $where->equalTo('sta.deb_statement_fdate', $sFromDate);
            }

            if (!empty($aDateRange[1])) {
                $oToDate = new \DateTime($aDateRange[1]);
                $sToDate = $oToDate->format('Y-m-d H:i:s');
                $where->equalTo('sta.deb_statement_tdate', $sToDate);
            }
        }

        // if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
        //     $oFromDate = new \DateTime($aFilter['from-date']);
        //     $sFromDate = $oFromDate->format('Y-m-d') . " 00:00:00";
        //     $oToDate = new \DateTime($aFilter['to-date']);
        //     $sToDate = $oToDate->format('Y-m-d') . " 23:59:59";

        //     $where->between('sta.statement_date', $sFromDate, $sToDate);
        // }

        // $where->equalTo('card_partner.is_deleted', 0);

        $select->where($where);
        $select->order('sta.statement_date DESC');

        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }

    public function getData($aFilter)
    {
        $select = new Select();
        $select->from(array('sta' => 'card_partner_statement'));

        $where = new Where();
        $where->equalTo('sta.company_id',           $aFilter['company_id']);
        $where->equalTo('sta.province_id',          $aFilter['province_id']);
        $where->equalTo('sta.card_partner_id',      $aFilter['card_partner_id']);
        
        if ( isset($aFilter['statement_id']) && $aFilter['statement_id'] > 0 ) {
            $where->equalTo('sta.id', $aFilter['statement_id']);
        }

        $select->where($where);
        $select->order('sta.statement_date DESC');
        $select->limit(1);

        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();

        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getDataReport($aFilter)
    {
        $select = new Select();
        $select->from('card_partner_statement');
        
        
        $select->join(
            'card_partner',
            'card_partner_statement.card_partner_id = card_partner.id',
            array(
                'card_partner_name' => 'name',
                'address',
                'tax_code',
                'contract_code_postpaid',
            ),
            $select::JOIN_LEFT
            );
        
        $select->join(
            'statement_adjust',
            'card_partner_statement.id = statement_adjust.statement_id',
            array(
                'adjust_amount_before_tax',
                'adjust_amount_tax',
                'adjust_amount_total',
                'adjust_discount',
                'adjust_payment_amount',
            ),
            $select::JOIN_LEFT
            );
        
        $where = new Where();
        $where->equalTo('card_partner_statement.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('card_partner_statement.id', $aFilter['statement_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }

    public function add($aData)
    {
        $this->tableGateway->insert($aData);
    }

    public function getDataV2($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'            => $aFilter['company_id'],
            'province_id'           => $aFilter['province_id'],
            'card_partner_id'       => $aFilter['card_partner_id'],
            'id'                    => $aFilter['id']
        ]);
        $row = $rowset->current();
        return $row;
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
}
