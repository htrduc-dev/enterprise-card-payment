<?php
namespace Airtime\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;

class AirtimeTransTable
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
    
    public function getDataV2($aFilter)
    {
        $select = new Select();
        $select->from(['trans' => 'airtime_trans']);
        
        $where = new Where();
        $where->equalTo('trans.marchant_company_id', $aFilter['company_id']);
        $where->equalTo('trans.id', $aFilter['card_pay_trans_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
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
        $select->from(['trans' => 'airtime_trans']);
        
        
        $where = new Where();
        $where->equalTo('trans.merchant_company_id', $infoAccount['company_id']);
        $where->equalTo('trans.merchant_province_id', $infoAccount['province_id']);
        
        if ( isset($aFilter['status']) && in_array($aFilter['status'], [0,1,2]) ) {
            $where->equalTo('trans.status', (int)$aFilter['status']);
        }
        
        if ( isset($aFilter['merchant_id']) && (int)$aFilter['merchant_id'] > 0 ) {
            $where->equalTo('trans.merchant_id', (int)$aFilter['merchant_id']);
        }

        $sFromDate = $sToDate = '';
        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $sFromDate  = FormatDateMyLib::filterToYDM($aFilter['from-date'], '00:00:00');
            $sToDate    = FormatDateMyLib::filterToYDM($aFilter['to-date'], '23:59:59');
            if (!empty($sFromDate) && !empty($sToDate)) {
                $where->expression(" (trans.created_at BETWEEN ? AND ?) ", array($sFromDate, $sToDate));
            }
        }
        
        $select->where($where);
        
        $select->order('trans.created_at DESC');
        
        $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
        $aResult = new Paginator($paginatorAdapter);
        return $aResult;
    }
    
}

