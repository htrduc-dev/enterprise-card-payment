<?php
namespace CardPartner\Model;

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
        $where->notEqualTo('id', 322412);
        
        $select->where($where);
        $select->order('created_at DESC');
        
        if ( isset($aFilter['limit']) && $aFilter['limit'] > 0 ) {
            $select->limit($aFilter['limit']);
        }
        else {
            $select->limit(20);
        }
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
    
}

