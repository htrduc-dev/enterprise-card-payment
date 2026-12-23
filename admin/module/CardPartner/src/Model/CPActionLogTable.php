<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGateway;

class CPActionLogTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getListLog($aFilter)
    {
        $select = new Select();
        $select->from(['log' => 'card_partner_action_log']);
        
        $select->join(
            'agency',
            'log.created_by = agency.id',
            array(
                'agency_fullname' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('log.company_id', $aFilter['company_id']);
        $where->equalTo('log.card_partner_id', $aFilter['card_partner_id']);
        $where->equalTo('log.contract_id', $aFilter['contract_id']);
        
        if ( isset($aFilter['type']) && $aFilter['type'] > 0 ) {
            $where->equalTo('log.type', $aFilter['type']);
        }
         
        
        $select->where($where);
        $select->order('log.created_at DESC');
        
        //$select->limit(30);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

