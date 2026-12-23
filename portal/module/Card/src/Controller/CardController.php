<?php

namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Card\Model\CardInfoTable;
use Application\Service\SendMailer;
use Base\Model\PartnerStaffTable;
use Card\Service\CardManager;
use Laminas\View\Model\JsonModel;

class CardController extends AbstractActionController
{
    private $cardInfoTable;
    private $partnerStaffTable;
    private $cardManager;

    public function __construct(CardInfoTable $cardInfoTable, PartnerStaffTable $partnerStaffTable, CardManager $cardManager)
    {
        $this->cardInfoTable        = $cardInfoTable;
        $this->partnerStaffTable    = $partnerStaffTable;
        $this->cardManager          = $cardManager;
    }
    
    public function sendMailAction()
    {
        
        $aPostData      = $this->params()->fromPost();
        $sTokenData     = !empty($aPostData['token_data']) ? trim($aPostData['token_data']) : '';
        
        $aDataToken     = $this->CommonFunction()->deTokenRequestUri($sTokenData);
        $bolPermission  = $this->CommonFunction()->checkPermission($aDataToken, $this->CurrentAccount());
        if (!$bolPermission) {
            echo -1;
            exit();
        }
        
        $iCardId = isset($aDataToken['data_id']) ? (int)$aDataToken['data_id'] : 0;
        if ( $iCardId > 0 ) {
            $aFilter = array(
                'company_id'                => $this->CurrentAccount()->company_id,
                'province_id'               => $this->CurrentAccount()->province_id,
                'card_partner_id'           => $this->CurrentAccount()->id,
                'id'                        => $iCardId,
            );
            $infoCard = $this->cardInfoTable->getDataV2($aFilter);
            
            if ( isset($infoCard['staff_id']) && $infoCard['staff_id'] > 0 ) {
                $infoStaff = $this->partnerStaffTable->getData($infoCard['staff_id']);
                if ( !empty($infoStaff['email']) ) {
                    $infoCard['card_number_show'] = $this->cardManager->decrypt($infoCard);
                    $this->CommonFunction()->sendMailCard($infoStaff['email'], $infoCard);
                    echo "00"; exit();
                }
            }
            echo "01"; exit();
        }
        echo $iCardId;
        exit;
    }

    protected function tempaleMail($name, $sImg)
    {
        $html = '
            <table style="table-layout: fixed; background-color: #ffffff;" width="750" cellspacing="0" cellpadding="0" border="0" bgcolor="#FFFFFF">
                <tbody>
                    <tr>
        				<td style="font-size: 28px; margin: 0px; font-family: Arial, sans-serif; font-weight: normal; line-height: 19px; color: #478fca; padding-bottom: 10px; padding-top: 15px;" valign="top" align="left">
           					Chào, ' . $name . '
        				</td>
        			</tr>
                    <tr>
        				<td style="font-family: Arial, sans-serif; line-height: 40px; color: #444444; font-size: 15px; font-weight: bold;" valign="top" align="left">
           					Hệ thống gửi bạn thông tin thẻ:
        				</td>
        			</tr>
                    <tr>
        				<td style="font-family: Arial, sans-serif; line-height: 19px; color: #444444;  valign="top" align="left">
           					<img src="' . $sImg . '" width="700">
        				</td>
        			</tr>
                    <tr>
        				<td style="font-family: Arial, sans-serif; line-height: 40px; color: #444444; font-size: 15px; font-weight: bold;" valign="top" align="left">
           					Trân trọng.
        				</td>
        			</tr>
                <tbody>
            </table>
        ';
        return $html;
    }

    public function searchGiveAwayAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'                => $infoAccount->company_id,
            'card_partner_id'           => $infoAccount->id,
            'card_number'               => $this->params()->fromQuery('keyword', ''),
            'card_type'                 => 1,
            'card_gift'                 => -1
        );

        $aResult = [];
        if ( !empty($aFilter['card_number']) ) {
            $aDataCard = $this->cardInfoTable->searchCardPrepaid($infoAccount, $aFilter);
            foreach ($aDataCard as $item) {
                $aResult[] = [
                    'id' => $item['id'],
                    'name' => $item['card_number'],
                ];
            }
        }

        return new JsonModel($aResult);
    }

    public function searchTopupAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'company_id'                => $infoAccount->company_id,
            'card_partner_id'           => $infoAccount->id,
            'card_number'               => $this->params()->fromQuery('keyword', ''),
            'card_type'                 => 1,
            'card_gift'                 => 0
        );

        $aResult = [];
        if ( !empty($aFilter['card_number']) ) {
            $aDataCard = $this->cardInfoTable->searchCardPrepaid($infoAccount, $aFilter);
            foreach ($aDataCard as $item) {
                $aResult[] = [
                    'id' => $item['id'],
                    'name' => $item['card_number'],
                ];
            }
        }

        return new JsonModel($aResult);
    }

    public function getInfoCardAction()
    {
        $iCardId = (int)$this->params()->fromQuery('card_id', 0);
        $infoCard = $this->cardInfoTable->getData($iCardId);

        $aResult = [];
        if ( isset($infoCard['id']) ) {
            $sCardNumberShow = '';
            $sData = $this->cardManager->decryptV2($infoCard['card_token']);
            if ( !empty($sData) ) {
                $sCardNumberShow = substr($sData, 0, 4);
                $sCardNumberShow = $sCardNumberShow .' '. substr($sData, 4, 4);
                $sCardNumberShow = $sCardNumberShow .' '. substr($sData, 8, 4);
                $sCardNumberShow = $sCardNumberShow .' '. substr($sData, 12);
            }

            $aResult = [
                'card_id'               => $infoCard['id'],
                'card_number'           => $infoCard['card_number'],
                'card_number_show'      => $sCardNumberShow,
                'amount'                => 0,
            ];
        }

        return new JsonModel($aResult);
    }
}
