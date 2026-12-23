<?php
namespace LookupInfo\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class ClientCardTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('client_card');
        
        $select->join(
            'card_info',
            'client_card.card_id = card_info.id',
            [],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('client_card.company_id', $infoAccount['company_id']);
        $where->equalTo('client_card.province_id', $infoAccount['province_id']);
        $where->equalTo('client_card.is_deleted', 0);
        
        
        if ( isset($infoAccount['privacy']) && $infoAccount['privacy'] == 1 ) {
            $where->equalTo('card_info.agency_id', $infoAccount['id']);
        }
        
        
        if ( !empty($aFilter['client_phone']) ) {
            $where->equalTo('client_card.client_phone', $aFilter['client_phone']);
        }
        
        if ( !empty($aFilter['card_number']) ) {
            $where->equalTo('card_info.card_suffix', $aFilter['card_number']);
        }
        
        if ( !empty($aFilter['from-date']) && !empty($aFilter['to-date']) ) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (client_card.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('client_card.created_at DESC');
        
        //echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
}

