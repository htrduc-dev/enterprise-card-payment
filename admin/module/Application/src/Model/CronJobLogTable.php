<?php
namespace Application\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class CronJobLogTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $aData['created_at'] = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, ['id' => $id]);
        }
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getListV1($aFilter)
    {
        $select = new Select();
        $select->from('cron_job_log');
        
        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        
        
        $where->expression(" (
            cron_job_id = 1 OR cron_job_id = 3) 
            AND DATE(created_at) = CURDATE() 
            AND DATE(completed_at) = CURDATE() 
            ", []);
        

        $select->where($where);
        
        $select->order('id ASC');
        
        //echo @$select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()); exit();
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult;
    }
}

