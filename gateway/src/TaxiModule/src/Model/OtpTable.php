<?php
namespace TaxiModule\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\Sql\Expression;

class OtpTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function add($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        //$aData['modified_at'] = date('Y-m-d H:i:s');
        
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getNumberOfDay($aFilter)
    {
        $select = new Select();
        $select->columns(array(
            'total_msg'                 => new Expression(' SUM(1) '),
        ));
        $select->from('otp');
        
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('phone', $aFilter['phone']);
        
        $where->expression(" DATE(created_at) = CURRENT_DATE() ", []);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        $infoData = $aResult->toArray();
        
        $iResult = 0;
        if ( isset($infoData[0]) ) {
            $iResult = (int)$infoData[0]['total_msg'];
        }
        
        return $iResult;
    }
}

