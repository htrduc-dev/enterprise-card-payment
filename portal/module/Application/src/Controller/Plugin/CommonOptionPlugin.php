<?php

namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Application\Model\ProvinceTable;

class CommonOptionPlugin extends AbstractPlugin
{
    private $provinceTable;

    public function __construct(ProvinceTable $provinceTable)
    {
        $this->provinceTable = $provinceTable;
    }

    public function optionProvince()
    {
        $aResult = [];
        $aData = $this->provinceTable->optionProvince();
        foreach ($aData as $item) {
            $aResult[$item->id] = $item->name;
        }

        return $aResult;
    }
    
    public function optionProvinceCode()
    {
        $aResult = [];
        $aData = $this->provinceTable->optionProvince();
        foreach ($aData as $item) {
            $aResult[$item->id] = $item->code;
        }
        
        return $aResult;
    }

    public function optionProvinceByAgency($aFilter)
    {
        $aResult = [];
        $aData = $this->provinceTable->getListByAgency($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->id] = $item->name;
        }

        return $aResult;
    }

    public function optionAgency($aFilter)
    {
        $aResult = [];
        $aData = $this->provinceTable->getListByAgency($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->id] = $item->name;
        }

        return $aResult;
    }

    public function optionStatus()
    {
        return array(
            '0' => 'Inactive',
            '1' => 'Active'
        );
    }

    public function optionCardStatus()
    {
        return array(
            '0' => 'Mới tạo',
            '1' => 'Hoạt động',
            '2' => 'Chờ duyệt',
            '3' => 'Đang thẩm định'
        );
    }

    public function optionYesNo()
    {
        return array(
            '0' => 'Không',
            '1' => 'Có'
        );
    }

    public function optionChucDanh()
    {
        return array(
            '1' => 'Lãnh đạo',
            '2' => 'Trưởng phòng',
            '3' => 'Trưởng nhóm',
            '4' => 'Nhân viên',
        );
    }

    // -----------------------------
    public function optionCardClass()
    {
        return array(
            '0' => 'Thẻ vật lý',
            '1' => 'Thẻ số',
        );
    }
}
