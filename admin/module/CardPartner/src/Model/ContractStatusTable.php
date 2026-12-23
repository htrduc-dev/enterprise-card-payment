<?php
namespace CardPartner\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class ContractStatusTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('contract_status');
        
        $select->order('ordering');
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

