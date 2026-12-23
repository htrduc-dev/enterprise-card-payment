<?php

namespace Application\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\Sql\Select;

use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Laminas\Db\TableGateway\TableGateway;

class ImageTable
{
    private $tableGateway;

    public function __construct(TableGatewayInterface $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    public function getList($aFilter)
    {
        $select = new Select();
        $select->from('image');

        $where = new Where();
        $where->equalTo('company_id', $aFilter['company_id']);
        $where->equalTo('type', 1);
        $where->equalTo('status', 1);
        $where->equalTo('is_deleted', 0);

        $select->where($where);
        $select->order('ordering');

        $aResult = $this->tableGateway->selectWith($select)->toArray();
        return $aResult;
    }
}
