<?php

namespace Report\Model;

use Laminas\Db\TableGateway\TableGatewayInterface;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Where;
use Laminas\Paginator\Adapter\DbSelect;
use Laminas\Paginator\Paginator;
use Application\MyLib\FormatDateMyLib;


class CardPartnerReport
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
    
    public function getDataView($aFilter)
    {
        $select = new Select();
        $select->from('card_partner');
        
        $select->join(
            ['agn1' => 'agency'],
            'card_partner.agency_id = agn1.id',
            array(
                'agn_creator' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['agn2' => 'agency'],
            'card_partner.agency_followup = agn2.id',
            array(
                'agn_followup' => 'fullname',
            ),
            $select::JOIN_LEFT
        );
        
        $select->join(
            ['cpc' => 'card_partner_contract'],
            'card_partner.id = cpc.card_partner_id',
            array(
                'contract_active_status' => 'active_status',
                'contract_code' => 'code',
                'contract_code_cms',
            ),
            $select::JOIN_LEFT
        );
        
        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $aFilter['company_id']);
        $where->equalTo('card_partner.id', $aFilter['card_partner_id']);
        
        $select->where($where);
        
        $aResult = $this->tableGateway->selectWith($select);
        return $aResult->current();
    }

    public function getList($infoAccount, $aFilter)
    {
        $select = new Select();
        $select->from('card_partner');


        $select->join(
            ['cpc' => 'card_partner_contract'],
            'card_partner.id = cpc.card_partner_id',
            array(
                'contract_active_status' => 'active_status'
            ),
            $select::JOIN_LEFT
        );


        $select->join(
            'province',
            'card_partner.province_id = province.id',
            array(
                'province_name' => 'name',
                'province_code' => 'code',
            ),
            $select::JOIN_LEFT
        );

        $select->join(
            'agency',
            'card_partner.process_by = agency.id',
            array(
                'agency_name' => 'fullname',
            ),
            $select::JOIN_LEFT
        );

        $where = new Where();
        $where->equalTo('card_partner.is_deleted', 0);
        $where->equalTo('card_partner.company_id', $infoAccount['company_id']);
        $where->equalTo('card_partner.status', 1);

        $where->expression('cpc.active_status = 1 AND cpc.card_type = 0 AND cpc.unblock_status <> 2', []);

        // if (!empty($aFilter['province_code'])) {
        //     $where->equalTo('province.code', $aFilter['province_code']);
        // }
        if (isset($aFilter['province_id']) && $aFilter['province_id'] > 0) {
            $where->equalTo('card_partner.province_id', $aFilter['province_id']);
        } else {
            $where->notEqualTo('card_partner.province_id', 99);
        }

        if (isset($aFilter['card_partner_id']) && $aFilter['card_partner_id'] > 0) {
            $where->equalTo('card_partner.id', $aFilter['card_partner_id']);
        }

        if (isset($aFilter['card_partner_group']) && $aFilter['card_partner_group'] > 0) {
            $where->equalTo('card_partner.vip_type', $aFilter['card_partner_group']);
        }

        $select->where($where);
        $select->order('card_partner.create_date DESC');
        // var_dump($select->getSqlString(new \Laminas\Db\Adapter\Platform\Mysql()));
        // exit();

        $aResult = array();
        if ($aFilter['act'] == 2) {
            $aResult = $this->tableGateway->selectWith($select);
        } else {
            $paginatorAdapter = new DbSelect($select, $this->tableGateway->getAdapter());
            $aResult = new Paginator($paginatorAdapter);
        }

        return $aResult;
    }

    public function total($infoAccount, $aFilter)
    {
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();


        $sFromDate = $sToDate = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);

            if (!empty($aDateRange[0])) {
                $oFromDate = new \DateTime($aDateRange[0]);
                $sFromDate = $oFromDate->format('Y-m-d');
            }

            if (!empty($aDateRange[1])) {
                $oToDate = new \DateTime($aDateRange[1]);
                $sToDate = $oToDate->format('Y-m-d');
            }
        } 
        else {
            $oFromDate = new \DateTime($aFilter['from-date']);
            $sFromDate = $oFromDate->format('Y-m-d');
            $oToDate = new \DateTime($aFilter['to-date']);
            $sToDate = $oToDate->format('Y-m-d');
        }

        $stmt->prepare('call p_card_partner_balance_v01(?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['customer_name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $aFilter['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(5, $sFromDate, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(6, $sToDate, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(7, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(8, $aFilter['page_size'], \PDO::PARAM_INT);

        $aQueryData = $stmt->execute();
        $aResult = array();
        foreach ($aQueryData as $item) {
            $aResult[] = $item;
        }

        return $aResult;
    }

    public function totalV1($infoAccount, $aFilter)
    {

        $sFromDateTime = $sToDateTime = '';
        if (!empty($aFilter['date_range'])) {
            $aDateRange = explode("::", $aFilter['date_range']);

            if (!empty($aDateRange[0])) {
                $sFromDateTime  = FormatDateMyLib::validYDMhis($aDateRange[0]);
            }

            if (!empty($aDateRange[1])) {
                $sToDateTime    = FormatDateMyLib::validYDMhis($aDateRange[1]);
            }
        }
        else {
            if ( !empty($aFilter['from-datetime']) && !empty($aFilter['to-datetime']) ) {
                $sFromDateTime  = FormatDateMyLib::filterToYDMhis($aFilter['from-datetime']);
                $sToDateTime    = FormatDateMyLib::filterToYDMhis($aFilter['to-datetime']);
            }
        }
        
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $stmt->prepare('call p_card_partner_balance_v01(?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['customer_name'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(4, $aFilter['customer_code'], \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(5, $aFilter['agency_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(6, $sFromDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(7, $sToDateTime, \PDO::PARAM_STR);
        $stmt->getResource()->bindParam(8, $aFilter['page_num'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(9, $aFilter['page_size'], \PDO::PARAM_INT);

        $stmt->execute();
        $aResult = $stmt->getReSource()->fetchAll(\PDO::FETCH_ASSOC);
        $stmt->getResource()->closeCursor();

        return $aResult;
    }

    // public function getTotalHORecord($infoAccount, $aFilter)
    // {
    //     $dbAdapter = $this->tableGateway->getAdapter();
    //     $stmt = $dbAdapter->createStatement();


    //     $sFromDate = $sToDate = '';
    //     if (!empty($aFilter['date_range'])) {
    //         $aDateRange = explode("::", $aFilter['date_range']);

    //         if (!empty($aDateRange[0])) {
    //             $oFromDate = new \DateTime($aDateRange[0]);
    //             $sFromDate = $oFromDate->format('Y-m-d');
    //         }

    //         if (!empty($aDateRange[1])) {
    //             $oToDate = new \DateTime($aDateRange[1]);
    //             $sToDate = $oToDate->format('Y-m-d');
    //         }
    //     } else {
    //         $oFromDate = new \DateTime($aFilter['from-date']);
    //         $sFromDate = $oFromDate->format('Y-m-d');
    //         $oToDate = new \DateTime($aFilter['to-date']);
    //         $sToDate = $oToDate->format('Y-m-d');
    //     }

    //     $stmt->prepare('call p_card_partner_balance_v01(?, ?, ?, ?, ?, ?, ?, ?)');
    //     $stmt->getResource()->bindParam(1, $infoAccount['company_id'], \PDO::PARAM_INT);
    //     $stmt->getResource()->bindParam(2, $aFilter['province_id'], \PDO::PARAM_INT);
    //     $stmt->getResource()->bindParam(3, $aFilter['customer_name'], \PDO::PARAM_STR);
    //     $stmt->getResource()->bindParam(4, $aFilter['agency_id'], \PDO::PARAM_INT);
    //     $stmt->getResource()->bindParam(5, $sFromDate, \PDO::PARAM_STR);
    //     $stmt->getResource()->bindParam(6, $sToDate, \PDO::PARAM_STR);
    //     $stmt->getResource()->bindParam(7, $aFilter['page_num'], \PDO::PARAM_INT);
    //     $stmt->getResource()->bindParam(8, $aFilter['page_size'], \PDO::PARAM_INT);

    //     $aQueryData = $stmt->execute();
    //     $aResult = array();
    //     foreach ($aQueryData as $item) {
    //         $aResult[] = $item;
    //     }

    //     return current($aResult)['total'];
    // }


    public function adjust()
    {
        /*
        $aFilter = array(
            'company_id'    => 2,
            'year'          => 2021,
            'month'         => 12
        );
        
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        
        $stmt->prepare('call card_partner_statement_adjust(?, ?, ?)');
        $stmt->getResource()->bindParam(1, $aFilter['company_id'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(2, $aFilter['year'], \PDO::PARAM_INT);
        $stmt->getResource()->bindParam(3, $aFilter['month'], \PDO::PARAM_INT);
        
        $aQueryData = $stmt->execute();
        */
        
        /*
        $dbAdapter = $this->tableGateway->getAdapter();
        $stmt = $dbAdapter->createStatement();
        $stmt->prepare('call sp_update_data()');
        $aQueryData = $stmt->execute();
        */
    }
}