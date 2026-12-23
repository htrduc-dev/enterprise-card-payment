<?php
namespace Invoice\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class InvoiceTable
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
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('invoice');
        
        $select->join(
            'card_partner',
            'invoice.card_partner_id = card_partner.id',
            [
                'customer_name' => 'name',
                'customer_code'
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['sta' => 'card_partner_statement'],
            'invoice.statement_id = sta.id',
            [
               
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('invoice.company_id', $infoAccount['company_id']);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('invoice.province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("invoice.province_id", 99);
        }
        
        //$where->equalTo('pay.status', 1);
        
        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('invoice.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('invoice.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if (isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0) {
            $where->equalTo('sta.agency_followup', $aFilter['agency_id']);
        }

        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (invoice.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }

        
        // $where->equalTo('card_partner.is_deleted', 0);
        
        $select->where($where);
        $select->order('invoice.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
}

