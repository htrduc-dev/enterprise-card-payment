<?php
namespace Application\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Application\Model\ProvinceTable;
use Account\Model\AgencyTable;

class CommonOptionPlugin extends AbstractPlugin
{
    private $provinceTable;
    private $agencyTable;
    
    public function __construct(ProvinceTable $provinceTable, AgencyTable $agencyTable)
    {
        $this->provinceTable    = $provinceTable;
        $this->agencyTable      = $agencyTable;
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
    
    public function optionProvinceV2()
    {
        $aResult = [];
        $aData = $this->provinceTable->optionProvince();
        foreach ($aData as $item) {
            if ( !empty($item->code) ) {
                $aResult[$item->code] = $item->name;
            }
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
        $aData = $this->agencyTable->optionAgency($aFilter);
        foreach ($aData as $item) {
            $aResult[$item->id] = $item->id .' - '. $item->fullname;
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
    
    public function optionActiveStatusContract()
    {
        return array(
            '0' => 'HĐ mới khởi tạo',
            '1' => 'HĐ đã thẩm định',
            '2' => 'HĐ chờ kiểm duyệt',
            '3' => 'HĐ chờ thẩm định',
        );
    }
    
    public function optionUnblockStatusContract()
    {
        return array(
            '0' => 'Khóa',
            '1' => 'Hoạt động',
            '2' => 'Chờ Thanh lý',
            '3' => 'Đã thanh lý',
        );
    }
    
    public function optionStatusCardTrans()
    {
        return array(
            '0' => 'GD khởi tạo',
            '1' => 'Thành công',
            '2' => 'Thất bại'
        );
    }
    
    public function optionYesNo()
    {
        return array(
            '0' => 'Không',
            '1' => 'Có'
        );
    }
    
    public function optionBusinessAreas()
    {
        return array(
            '1' => 'Bất động sản',
            '2' => 'Dịch vụ',
            '3' => 'Nông nghiệp',
            '4' => 'Tài chính',
            '5' => 'Bán lẻ',
            '6' => 'Sản xuất',
            '7' => 'Thông tin',
            '99' => 'Khác',
        );
    }
    
    public function paymentStatus()
    {
        return [
            '0'     => 'Khởi tạo',
            '1'     => 'Thành công',
            '2'     => 'Thất bại',
        ];
    }
    
    public function paymentType()
    {
        return [
            '1' => 'Thanh toán',
            '2' => 'Hoàn trả',
        ];
    }
    
    public function optionTransType()
    {
        return [
            '1' => 'Tự động',
            '2' => 'Nhập PIN',
            '3' => 'QR Scan',
        ];
    }
    
    public function optionStatusStatment()
    {
        return array(
            '0' => 'Hóa đơn khởi tạo',
            '1' => 'Hóa đơn chờ thanh toán',
            '2' => 'Hóa đơn đã thanh toán',
        );
    }
    
    public function optionStatusRefund()
    {
        return array(
            '0' => 'Chờ duyệt',
            '1' => 'Đã duyệt',
            '2' => 'Từ chối'
        );
    }
    
    public function optionStatusOffline()
    {
        return array(
            '0' => 'Chờ duyệt',
            '1' => 'Đã duyệt',
            '2' => 'Từ chối'
        );
    }
}

