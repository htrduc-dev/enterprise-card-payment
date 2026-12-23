<?php
namespace Base\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class StatementDateTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getOption($aFilter)
    {
        $select = new Select();
        $select->from('statement_date');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        
        $select->where($where);
        $select->order('created_at DESC');
        $select->limit(10);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

