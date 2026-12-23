<?php
namespace Card\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Card\Service\CardManager;
use Card\Model\CardInfoTable;

class CardView extends AbstractHelper
{
    private $aGlobalConfig;
    private $cardManager;
    private $cardInfoTable;
    
    public function __construct($aGlobalConfig, CardManager $cardManager, CardInfoTable $cardInfoTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->cardManager              = $cardManager;
        $this->cardInfoTable            = $cardInfoTable;
    }
    
    public function showCardNumber($sCardToken)
    {
        $sResult = '';
        if ( !empty($sCardToken) ) {
            $sData = $this->cardManager->decryptV2($sCardToken);
            if ( !empty($sData) ) {
                $sResult = substr($sData, 0, 4);
                $sResult = $sResult .' '. substr($sData, 4, 4);
                $sResult = $sResult .' '. substr($sData, 8, 4);
                $sResult = $sResult .' '. substr($sData, 12);
            }
        }
        return $sResult;
    }
    
    public function getAvailabilityLimit($aFilter)
    {
        $iResult = 0;
        $infoData = $this->cardInfoTable->getAvailabilityLimit($aFilter);
        if ( isset($infoData['card_id']) ) {
            $iResult = (int)$infoData['hanmuc_khadung_ngay'];
            if ( $iResult > (int)$infoData['hanmuc_khadung_thang'] ) {
                $iResult = (int)$infoData['hanmuc_khadung_thang'];
            }
            if ( $iResult > (int)$infoData['hanmuc_khadung_doitac'] ) {
                $iResult = (int)$infoData['hanmuc_khadung_doitac'];
            }
        }
        return $iResult;
    }
}

