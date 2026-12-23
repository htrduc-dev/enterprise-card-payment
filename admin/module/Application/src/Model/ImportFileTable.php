<?php
namespace Application\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class ImportFileTable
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
    
    public function getDataV3($aFilter)
    {
        $rowset = $this->tableGateway->select([
            'company_id'    => $aFilter['company_id'],
            'id'            => $aFilter['data_id']
        ]);
        $row = $rowset->current();
        return $row;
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
        if ( $id > 0 ) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }
    
    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from(['file' => 'import_file']);
        
        $select->join(
            ['a1' => 'agency'],
            'file.created_by = a1.id',
            [
                'agency_creator' => 'fullname',
            ],
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['a2' => 'agency'],
            'file.process_by = a2.id',
            [
                'agency_name' => 'fullname',
            ],
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('file.company_id', $infoAccount['company_id']);
        $where->equalTo('file.confirmed', $aFilter['confirmed']);
        $where->equalTo('file.type', $aFilter['type']);
        
        $iStatus = (int)$aFilter['active_status'];
        if ( in_array($iStatus, [0, 1, 2, 3]) ) {
            $where->equalTo('file.active_status', $aFilter['active_status']);
        }
        
        if ( !empty($aFilter['title']) ) {
            $where->like('file.title', '%'.$aFilter['title'].'%');
        }
        
        if ( isset($aFilter['agency_id']) && $aFilter['agency_id'] > 0 ) {
            $where->equalTo('file.created_by', $aFilter['agency_id']);
        }
        
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (file.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }

        }
        
        $select->where($where);
        
        $select->order('file.id DESC');
        
        $aResult = array();
        if ( isset($aFilter['act']) && $aFilter['act'] == 2 ) {
            $aResult = $this->tableGateway->selectWith($select);
        }
        else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }
        return $aResult;
        
        return $aResult;
    }
}

