<?php
namespace CardPartner\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use CardPartner\Model\CardPartnerTable;
use CardPartner\Model\StatementDateTable;

class CardPartnerOptionPlugin extends AbstractPlugin
{
    private $cardPartnerTable;
    private $statementDateTable;
    
    public function __construct(CardPartnerTable $cardPartnerTable, StatementDateTable $statementDateTable)
    {
        $this->cardPartnerTable     = $cardPartnerTable;
        $this->statementDateTable   = $statementDateTable;
    }
    
    public function optionCardPartner($aFilter)
    {
        $aResult = [];
        $aData = $this->cardPartnerTable->getOption($aFilter);
        foreach ($aData as $item) {
            $aResult[$item['id']] = $item['name'];
        }
        
        return $aResult;
    }
    
    public function optionContractStatus()
    {
        return array(
            '0' => 'Khóa',
            '1' => 'Hoạt động',
            '2' => 'Thanh lý'
        );
    }
    
    public function optionStatementDate($aFilter)
    {
        $aResult = [];
        $aData = $this->statementDateTable->getOption($aFilter);
        foreach ($aData as $item) {
            
            $sKey = $item->statement_fdate .'::'. $item->statement_tdate;
            $sVal = '';
            
            if ( !empty($item->statement_fdate) ) {
                $oDateTime = new \DateTime($item->statement_fdate);
                $sVal = $oDateTime->format('d-m-Y H:i:s');
            }
            
            if ( !empty($item->statement_tdate) ) {
                $oDateTime = new \DateTime($item->statement_tdate);
                $oDateTime->modify("-1 second");
                $sVal = $sVal .' - '. $oDateTime->format('d-m-Y H:i:s');
            }
            
            $aResult[$sKey] = $sVal;
        }
        
        return $aResult;
    }
    
    public function getListStatementDate($aFilter)
    {
        $aResult = [];
        $aFilter['limit'] = 60;
        $aData = $this->statementDateTable->getOption($aFilter);
        foreach ($aData as $item) {
            
            $sKey = $item->statement_fdate .'::'. $item->statement_tdate;
            $sVal = '';
            
            if ( !empty($item->statement_fdate) ) {
                $oDateTime = new \DateTime($item->statement_fdate);
                $sVal = $oDateTime->format('d-m-Y H:i:s');
            }
            
            if ( !empty($item->statement_tdate) ) {
                $oDateTime = new \DateTime($item->statement_tdate);
                $oDateTime->modify("-1 second");
                $sVal = $sVal .' - '. $oDateTime->format('d-m-Y H:i:s');
            }
            
            $aResult[$sKey] = $sVal;
        }
        
        return $aResult;
    }
    
    public function optionPartnerType()
    {
        return [
            '0' => 'Doanh nghiệp',
            '1' => 'Cá nhân',
            '2' => 'Văn phòng đại diện',
            '3' => 'CN - Cty thành viên',
            '4' => 'Doanh nghiệp phụ thuộc',
            '5' => 'Doanh nghiệp nước ngoài',
        ];
    }
    
    public function optionPartnerGroup()
    {
        return [
            '1' => 'KH thường',
            '2' => 'KH đồng thương hiệu',
            '3' => 'CBNV Abc',
            '4' => 'KH VIP',
        ];
    }
    
    public function optionStatementYear()
    {
        $aResult = [];
        $iCurrentYear = date('Y');
        for ($i=$iCurrentYear; $i>$iCurrentYear - 4; $i--) {
            if ($i > 2020) {
                $aResult[$i] = $i;
            }
        }
        return $aResult;
    }
}

