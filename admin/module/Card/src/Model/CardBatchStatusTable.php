<?php
namespace Card\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class CardBatchStatusTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('card_batch_status');
       
        $select->order('ordering');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

