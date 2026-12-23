<?php
namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class CardStatusTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('card_status');
        
        $where = new Where();
        $where->lessThanOrEqualTo('id', 10);
        
        $select->where($where);
        
        $select->order('ordering');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

