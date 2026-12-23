<?php

namespace Setting\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;

class FunctionTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function getVirtualFunctionName()
    {
        $select = new Select();
        $select->quantifier(Select::QUANTIFIER_DISTINCT);
        $select->columns(['name']);
        $select->from('functions');

        $where = new Where();

        $select->where($where);

        $select->order('name ASC');

        $aResult = $this->tableGateway->selectWith($select);
        $aResult = $aResult->toArray();

        // create a dummy name list of column `name` in table 'function'
        $virtualResult = array();
        $i = 1;
        foreach ($aResult as $item) {
            $virtualResult[] = ['id' => $i, 'name' => $item['name']];
            $i++;
        }
        return $virtualResult;
    }

    function searchSelect($keyword)
    {
        $data = $this->getVirtualFunctionName();
        foreach ($data as $key => $item) {
            if (!preg_match('/' . strtolower($keyword) . '/', strtolower($item['name']))) {
                unset($data[$key]);
            }
        }
        return ($data);
    }

    public function virtualFunctionNameOption()
    {
        $data = $this->getVirtualFunctionName();
        $result = array();
        foreach ($data as $item) {
            $result[$item['id']] = $item['name'];
        }
        return $result;
    }
}