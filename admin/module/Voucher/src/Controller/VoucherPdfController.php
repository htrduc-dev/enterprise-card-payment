<?php

namespace Voucher\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Voucher\Model\VoucherTable;
use Voucher\Service\VoucherManager;
use Mpdf\Mpdf;
use Setting\Model\CompanyConfigTable;

class VoucherPdfController extends AbstractActionController
{
    private $aGlobalConfig;
    private $voucherTable;
    private $voucherManager;
    private $companyConfigTable;

    public function __construct($aGlobalConfig, VoucherTable $voucherTable, VoucherManager $voucherManager, CompanyConfigTable $companyConfigTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->voucherTable             = $voucherTable;
        $this->voucherManager           = $voucherManager;
        $this->companyConfigTable       = $companyConfigTable;
    }

    public function indexAction()
    {
        $aFilter = array(
            'campaign_id'           => (int)$this->params()->fromQuery('campaign_id'),
            'card_number'           => $this->params()->fromQuery('card_number'),
        );

        //-- Get Voucher template
        $sVoucherTemplate = '';
        $aFilterCompanyConfig = array(
            'company_id'            => $this->CurrentAccount()->company_id,
        );
        $infoCompanyConfig = $this->companyConfigTable->getDataV3($aFilterCompanyConfig);
        if (!empty($infoCompanyConfig['voucher_template'])) {
            $sVoucherTemplate = '/uploads' . $infoCompanyConfig['voucher_template'];
        }

        $uri = $this->getRequest()->getUri();
        $sBaseUrl = sprintf('%s://%s', $uri->getScheme(), $uri->getHost());

        $infoAccount = $this->CurrentAccount();
        $aResult = $this->voucherTable->getReleased($infoAccount, $aFilter);
        $html = '<div class="boxdata">';
        foreach ($aResult as $item) {
            $item['series'] = $this->voucherManager->decrypt($item['card_token']);
            $html .= $this->getTemplate($sVoucherTemplate, $item);
        }
        $html .= '</div>';
        $sPath = $_SERVER['DOCUMENT_ROOT'] . '/pdf/example008.pdf';
        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4',
            'default_font_size' => 19,
            'default_font' => 'RobotoCondensed-Bold'
        ]);

        $aContextOptions = array(
            "ssl" => array(
                "verify_peer" => false,
                "verify_peer_name" => false,
            ),
        );

        $stylesheet = file_get_contents($sBaseUrl . '/css/voucher-pdf.css', false, stream_context_create($aContextOptions));

        $mpdf->curlAllowUnsafeSslRequests = true;
        $mpdf->WriteHTML($stylesheet, 1);
        $mpdf->WriteHTML($html, 2);
        $mpdf->SetMargins(0, 0, 65);
        $mpdf->Output($sPath, 'I');
        $mpdf->debug = true;

        exit();
    }

    protected function getTemplate($sVoucherTemplate, $aData)
    {

        $html = '
            <div class="tbl-voucher">
                <img src="' . $sVoucherTemplate . '" width="100%" />
                <div class="voucherInfo">
                    <div class="QRCode">
                        <img src="/uploads' . $aData['qr_url'] . '" >
                    </div>
                    <div class="voucherData">
                    <div class="price">' . number_format($aData['balance'], 0, ',', '.') . ' <span>VNĐ</span></div>
                    <div class="date">Thời hạn sử dụng: ' . $aData['end_date'] . '</div>
                    <div class="series">' . $aData['series'] . '</div>
                    </div>
                </div>
            </div>
        ';

        return $html;
    }
}