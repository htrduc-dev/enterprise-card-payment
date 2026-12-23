<?php
namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\Sql\Expression;
use Application\MyLib\FormatDateMyLib;

class CardInfoReport
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['ta' => 'card_info']);
        
        $select->join(
            ['cp' => 'card_partner'],
            'ta.card_partner_id = cp.id',
            [
                'card_partner_name' => 'name',
                'contract_code_postpaid',
                'contract_code_prepaid',
                'partner_limit',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agency1' => 'agency'],
            'ta.agency_id = agency1.id',
            array(
                'agency_fullname' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agency2' => 'agency'],
            'ta.process_by = agency2.id',
            array(
                'agency_process' => 'fullname'
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('ta.is_deleted', 0);
        $where->equalTo('ta.company_id', $infoAccount['company_id']);
        $where->equalTo('ta.card_type', 0);
        
        if ( isset($aFilter['province_id']) && $aFilter['province_id'] > 0 ) {
            $where->equalTo('ta.province_id', $aFilter['province_id']);
        }
        else {
            $where->notEqualTo("ta.province_id", 99);
        }
        
        if ( isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0 ) {
            $where->equalTo('ta.card_partner_id', $aFilter['card_partner_id']);
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('ta.agency_id', $aFilter['agency_id']);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->like('ta.card_number', '%' . $aFilter['card_number'] . '%');
        }
        
        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (ta.create_date BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        
        $select->where($where);
        $select->order('ta.create_date DESC');
        
        // echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        
        return $aResult;
    }
}

