<?php
namespace WebApp\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class CPRegInfTable
{
    private $tableGateway;
    
    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }
    
    public function add($aData)
    {
        $aData['created_at']   = date('Y-m-d H:i:s');
        $this->tableGateway->insert($aData);
        return $this->tableGateway->lastInsertValue;
    }
    
    public function getData($id)
    {
        $id = (int)$id;
        $rowset = $this->tableGateway->select(['id' => $id]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByCode($sCode)
    {
        $rowset = $this->tableGateway->select(['merchant_code' => $sCode]);
        $row = $rowset->current();
        return $row;
    }
    
    public function getDataByCompany($iCompanyId)
    {
        $iCompanyId = (int)$iCompanyId;
        $rowset = $this->tableGateway->select(['company_id' => $iCompanyId]);
        $row = $rowset->current();
        return $row;
    }
    
    public function checkDataCardPartner($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $where = new Where();
        $where->equalTo('company_id', (int)$aFilter['company_id']);
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('tax_code', $aFilter['tax_code']);
        }
        
        if ( !empty($aFilter['phone']) ) {
            $where->equalTo('tel', $aFilter['phone']);
        }
        
        if ( !empty($aFilter['email']) ) {
            $where->equalTo('email', $aFilter['email']);
        }
        
        $select->where($where);
        
        //echo $select->getSqlString(new \Zend\Db\Adapter\Platform\Mysql());
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function checkDataReg($aFilter)
    {
        $select = new Select();
        $select->from('card_partner_reg_inf');
        
        $where = new Where();
        $where->equalTo('company_id', (int)$aFilter['company_id']);
        
        if ( !empty($aFilter['tax_code']) ) {
            $where->equalTo('tax_code', $aFilter['tax_code']);
        }
        
        if ( !empty($aFilter['phone']) ) {
            $where->equalTo('phone', $aFilter['phone']);
        }
        
        if ( !empty($aFilter['email']) ) {
            $where->equalTo('email', $aFilter['email']);
        }
        
        $select->where($where);
        
        //echo $select->getSqlString(new \Zend\Db\Adapter\Platform\Mysql());
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }
    
    public function getSaleStaff($aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call auto_assign_sale_staff(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['type'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
}

