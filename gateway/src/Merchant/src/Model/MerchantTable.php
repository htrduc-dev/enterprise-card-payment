<?php
namespace Merchant\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

class MerchantTable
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
    
    public function validateHoldVoucher($aData)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call merchant_valid_hold_voucher(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aData['merchant_id']);
        $stmt->getResource()->bindParam(2, $aData['voucher_price']);
        $stmt->getResource()->bindParam(3, $aData['voucher_number']);
        
        $aQueryData = $stmt->execute();
        $infoData = $aQueryData->current();
        return $infoData;
    }
}

