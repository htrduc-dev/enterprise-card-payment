<?php

namespace Voucher\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class VoucherBankTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function update($id, $aData)
    {
        $id = (int)$id;
        if ($id > 0) {
            $this->tableGateway->update($aData, array('id' => $id));
        }
    }

    public function getVoucherBank($Data)
    {
        $select = new Select();
        $select->from('voucher_bank');

        $where = new Where();
        $where->equalTo('company_id', $Data['company_id']);
        $where->equalTo('province_id', $Data['province_id']);
        $where->equalTo('used', 0);

        $select->where($where);

        $aResult = $this->tableGateway->selectWith($select);
        // echo $select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql());
        // exit();

        return $aResult->current();
    }
}