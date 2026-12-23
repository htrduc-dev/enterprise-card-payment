<?php

namespace Card\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Card\Model\CardPayOfflineTable;
use Card\Form\PayOfflineForm;
use Laminas\View\Model\ViewModel;
use Card\Service\CardManager;
use Card\Model\CardInfoTable;
use Laminas\Session\Validator\Id;
use TransportMana\Model\TaxiTable;
use TransportMana\Model\DriverTable;
use Card\Model\CardPayTransTable;
use Application\Model\CompanyTable;
use Laminas\Http\Client;


class PayOfflineController extends AbstractActionController
{
    private $companyTable;
    private $cardPayOfflineTable;
    private $cardInfoTable;
    private $taxiTable;
    private $driverTable;
    private $cardPayTransTable;
    private $cardManager;
    private $trans_type = 5;

    public function __construct(CompanyTable $companyTable, CardPayOfflineTable $cardPayOfflineTable, CardInfoTable $cardInfoTable, TaxiTable $taxiTable, DriverTable $driverTable, CardPayTransTable $cardPayTransTable, CardManager $cardManager)
    {
        $this->companyTable             = $companyTable;
        $this->cardPayOfflineTable      = $cardPayOfflineTable;
        $this->cardInfoTable            = $cardInfoTable;
        $this->taxiTable                = $taxiTable;
        $this->driverTable              = $driverTable;
        $this->cardPayTransTable        = $cardPayTransTable;
        $this->cardManager              = $cardManager;
    }

    public function indexAction()
    {

        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'card_number'           => $this->params()->fromQuery('card_number'),
            'status'                => $this->params()->fromQuery('status', -1),
            'card_batch_id'         => $this->params()->fromQuery('card_batch_id'),
            'card_partner_id'       => $this->params()->fromQuery('card_partner_id'),
            'from-date'             => $this->params()->fromQuery('from-date', date('01-m-Y')),
            'to-date'               => $this->params()->fromQuery('to-date', date('d-m-Y')),
        );
        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $oPaginator = $this->cardPayOfflineTable->getList($infoAccount, $aFilter);
        $oPaginator->setCurrentPageNumber($iPage);
        $oPaginator->setItemCountPerPage($iLimit);

        $optionStatus = $this->CommonOption()->optionStatusOffline();
        
        return new ViewModel([
            'aFilter'           => $aFilter,
            'iOffset'           => $iOffset,
            'oPaginator'        => $oPaginator,
            'optionStatus'      => $optionStatus,
        ]);
    }

    public function addAction()
    {
        $sError = '';
        $oForm = new PayOfflineForm();

        if ($this->getRequest()->isPost()) {
            $aRequestData = $this->getRequest()->getPost()->toArray();
            $oForm->setData($aRequestData);

            if ($oForm->isValid()) {
                $aData = $oForm->getData();
                $aValidData = $this->validateCard($aData);
                
                
                if (isset($aValidData['result']) && $aValidData['result'] != 0) {
                    $sError = $aValidData['message'];
                } 
                else {
                    $infoCard = $aValidData['data'];
                }
                
                $infoTaxi = $this->infoTaxi($aData['taxi_code']);
                if ( !isset($infoTaxi->id) ) {
                    $sError = 'Không tìm thấy thông tin phương tiện';
                }
                
                $infoDriver = $this->infoDriver($aData['driver_code']);
                if ( !isset($infoDriver->id) ) {
                    $sError = 'Không tìm thấy thông tin lái xe';
                }
                
                if ( $aData['trans_id'] > 0 ) {
                    $aFilterCardPayTrans = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'card_pay_trans_id'     => $aData['trans_id']
                    );
                    $infoCardPayTrans = $this->cardPayTransTable->getDataV2($aFilterCardPayTrans);
                    if ( isset($infoCardPayTrans['id']) ) {
                        if ( $infoCardPayTrans['status'] != 1 ) {
                            $sError = 'Giao dịch không thành công.';
                        }
                        
                        $aFilterStatement = array(
                            'company_id'            => $this->CurrentAccount()->company_id,
                            'card_pay_trans_id'     => $aData['trans_id']
                        );
                        $infoStatement = $this->cardPayTransTable->checkStatement($aFilterStatement);
                        if ( isset($infoStatement['status']) && $infoStatement['status'] == 1  ) {
                            $sError = 'Giao dịch đã chốt kỳ sao kê.';
                        }
                    }
                    else {
                        $sError = 'Giao dịch không tồn tại.';
                    }
                }
                
                if ( empty($sError) ) {

                    $iTaxiId        = isset($infoTaxi['taxi_id_mlo'])   ? $infoTaxi['taxi_id_mlo']      : 0;
                    $sTaxiCode      = isset($infoTaxi['taxi_code'])     ? $infoTaxi['taxi_code']        : '';
                    $sTaxiSerial    = isset($infoTaxi['taxi_serial'])   ? $infoTaxi['taxi_serial']      : '';

                    $iDriverId          = isset($infoDriver['driver_id_mlo'])       ? $infoDriver['driver_id_mlo']      : 0;
                    $sDriverPhone       = isset($infoDriver['phone'])               ? $infoDriver['phone']              : '';
                    $sDriverFullname    = isset($infoDriver['fullname'])            ? $infoDriver['fullname']           : '';
                    $sDriverCode        = isset($infoDriver['driver_code'])         ? $infoDriver['driver_code']        : '';
                    $iDriverCompanyId   = isset($infoDriver['company_id'])          ? $infoDriver['company_id']         : 0;
                    $iDriverProvinceId  = isset($infoDriver['province_id'])         ? $infoDriver['province_id']        : 0;


                    $aPayOffline = [
                        'card_id'               => $infoCard['id'],
                        'card_number'           => $infoCard['card_number'],
                        'card_name'             => $infoCard['card_name'],
                        'card_mobile'           => $infoCard['mobile'],
                        'card_partner_id'       => $infoCard['card_partner_id'],
                        'card_batch_id'         => $infoCard['card_batch_id'],
                        'card_type'             => $infoCard['card_type'],
                        'card_company_id'       => $infoCard['company_id'],
                        'card_province_id'      => $infoCard['province_id'],
                        'amount'                => $aData['amount'],
                        'notes'                 => $aData['notes'],
                        'taxi_id'               => $iTaxiId,
                        'taxi_code'             => $sTaxiCode,
                        'taxi_serial'           => $sTaxiSerial,
                        'driver_id'             => $iDriverId,
                        'driver_phone'          => $sDriverPhone,
                        'driver_name'           => $sDriverFullname,
                        'driver_code'           => $sDriverCode,
                        'driver_company_id'     => $iDriverCompanyId,
                        'driver_province_id'    => $iDriverProvinceId,
                        'created_by'            => $this->CurrentAccount()->id,
                        'trans_id'              => 0,
                        'parent_trans_id'       => $aData['trans_id'],
                    ];
                    $this->cardPayOfflineTable->add($aPayOffline);

                    return $this->redirect()->toRoute('card/pay-offline');
                }
            }
        }
        else {
            
            $iTransId = (int)$this->params()->fromQuery('trans_id', 0);
            if ( $iTransId > 0 ) {
                $oForm->get('trans_id')->setValue($iTransId);
                
                $aFilterCardPayTrans = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'card_pay_trans_id'     => $iTransId
                );
                $infoCardPayTrans = $this->cardPayTransTable->getDataV2($aFilterCardPayTrans);
                if ( isset($infoCardPayTrans['id']) ) {
                    if ( $infoCardPayTrans['status'] == 1 ) {
                        $oForm->get('taxi_code')->setValue($infoCardPayTrans['taxi_code']);
                        $oForm->get('driver_code')->setValue($infoCardPayTrans['driver_code']);
                        
                        $sCardNumber = $this->cardManager->decryptV2($infoCardPayTrans['card_token']);
                        $oForm->get('card_number')->setValue($sCardNumber);
                    }
                    else {
                        $sError = 'Giao dịch không thành công.';
                    }
                    
                    $aFilterStatement = array(
                        'company_id'            => $this->CurrentAccount()->company_id,
                        'card_pay_trans_id'     => $iTransId
                    );
                    $infoStatement = $this->cardPayTransTable->checkStatement($aFilterStatement);
                    if ( isset($infoStatement['status']) && $infoStatement['status'] == 1  ) {
                        $sError = 'Giao dịch đã chốt kỳ sao kê.';
                    }
                    
                }
                else {
                    $sError = 'Không tìm thấy thông tin giao dịch.';
                }
            }
            
        }

        return new ViewModel([
            'oForm'     => $oForm,
            'sError'    => $sError
        ]);
    }


    public function processTransAction()
    {
        if ($this->getRequest()->isPost()) {

            $aPostData = $this->params()->fromPost();
            $iDataId = isset($aPostData['data_id']) ? (int)$aPostData['data_id'] : 0;
            $sAct = !empty($aPostData['act']) ? trim($aPostData['act']) : '';

            if ($iDataId > 0) {
                $aFilter = array(
                    'company_id'            => $this->CurrentAccount()->company_id,
                    'province_id'           => $this->CurrentAccount()->province_id,
                    'id'                    => $iDataId,
                );

                $infoData = $this->cardPayOfflineTable->getDataV3($aFilter);
                if (isset($infoData['approved']) && $infoData['approved'] == 0) {
                    $iStatus = 0;
                    if ($sAct == 'yes')         $iStatus = 1;
                    else                        $iStatus = 2;

                    if ( $iStatus == 1 ) {
                        
                        $sRefNo = '';
                        $iStatementId = 0;
                        if ( (int)$infoData['parent_trans_id'] > 0 ) {
                            $aFilterStatement = array(
                                'company_id'            => $this->CurrentAccount()->company_id,
                                'card_pay_trans_id'     => $infoData['parent_trans_id']
                            );
                            $infoStatement = $this->cardPayTransTable->checkStatement($aFilterStatement);
                            $iStatementId = isset($infoStatement['id']) ? $infoStatement['id'] : 0;
                            $sRefNo = $infoData['parent_trans_id'] .'_TT_'. $infoData['id'];
                            
                            if ( isset($infoStatement['status']) && $infoStatement['status'] == 1  ) {
                                echo -2; 
                                exit();
                            }
                        }
                        
                        $aFilter = array(
                            'card_id'   => $infoData['card_id'],
                            'amount'    => $infoData['amount']
                        );
                        $aValidData = $this->cardInfoTable->validPayment($aFilter);
                        
                        if ( isset($aValidData['result']) && $aValidData['result'] == 0 ) {
                            $infoCard = $this->cardInfoTable->getData($infoData['card_id']);
                            $aCardTrans = [
                                'trans_type'            => $this->trans_type,
                                'card_id'               => $infoCard['id'],
                                'card_number'           => $infoCard['card_number'],
                                'card_name'             => $infoCard['card_name'],
                                'card_mobile'           => $infoCard['mobile'],
                                'card_partner_id'       => $infoCard['card_partner_id'],
                                'card_batch_id'         => $infoCard['card_batch_id'],
                                'card_type'             => $infoCard['card_type'],
                                'card_company_id'       => $infoCard['company_id'],
                                'card_province_id'      => $infoCard['province_id'],
                                'card_agency_id'        => $infoCard['agency_id'],
                                'card_limit'            => $infoCard['card_limit'],
                                'card_balance'          => $infoCard['balance'],
                                'department_id'         => $infoCard['department_id'],
                                'staff_id'              => $infoCard['staff_id'],
                                'paid_amount'           => $infoData['amount'],
                                'trans_id'              => 0,
                                'notes'                 => $infoData['notes'],
                                'taxi_id'               => $infoData['taxi_id'],
                                'taxi_code'             => $infoData['taxi_code'],
                                'taxi_serial'           => $infoData['taxi_serial'],
                                'driver_id'             => $infoData['driver_id'],
                                'driver_phone'          => $infoData['driver_phone'],
                                'driver_name'           => $infoData['driver_name'],
                                'driver_code'           => $infoData['driver_code'],
                                'driver_company_id'     => $infoData['driver_company_id'],
                                'driver_province_id'    => $infoData['driver_province_id'],
                                'status'                => 0,
                                'ref_no'                => $sRefNo,
                            ];
                            $iCardPayTransId = $this->cardPayTransTable->add($aCardTrans);
                            
                            if ( $iCardPayTransId > 0 ) {
                                $aDataUpdate = array(
                                    'trans_id'              => $iCardPayTransId,
                                    'approved'              => $iStatus,
                                    'approved_at'           => date('Y-m-d H:i:s'),
                                    'approved_by'           => $this->CurrentAccount()->id
                                );
                                $this->cardPayOfflineTable->update($iDataId, $aDataUpdate);
                                
                                $aFilter = array(
                                    'card_pay_trans_id' => $iCardPayTransId,
                                    'ref_trans_id'      => (int)$infoData['parent_trans_id'],
                                    'statement_id'      => $iStatementId
                                );
                                $this->cardPayOfflineTable->finishPayOffline($aFilter);
                                
                            }
                        } 
                    }
                    else {
                        $aDataUpdate = array(
                            'trans_id'              => $iCardPayTransId,
                            'approved'              => $iStatus,
                            'approved_at'           => date('Y-m-d H:i:s'),
                            'approved_by'           => $this->CurrentAccount()->id,
                            'notes'                 => trim($aPostData['notes'])
                        );
                        $this->cardPayOfflineTable->update($iDataId, $aDataUpdate);
                    }
                }
            }
            echo $iDataId;
            exit();
        }
    }


    public function lookupCardAction()
    {
        $sCardNumber = $this->params()->fromQuery('card_number');

        $infoData = array();
        if (!empty($sCardNumber)) {

            $sCardNumber = trim($sCardNumber);
            if (strlen($sCardNumber) == 10) {
                $iCompanyId = $this->CurrentAccount()->company_id;
                $infoCompany = $this->companyTable->getData($iCompanyId);

                $sCardPrefix = !empty($infoCompany['card_prefix']) ? $infoCompany['card_prefix'] : '120793';
                $sCardNumber = $sCardPrefix . $sCardNumber;
            }

            $aFilter = array(
                'company_id'    => $this->CurrentAccount()->company_id,
                'card_number'   => $sCardNumber
            );
            $sCardToken = $this->cardManager->encrypt($aFilter);

            $aFilter['card_token'] = $sCardToken;
            $infoData = $this->cardInfoTable->getDataByTokenV2($aFilter);
        }

        $optionProvince = $this->CommonOption()->optionProvince();

        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoData'              => $infoData,
            'optionProvince'        => $optionProvince,
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }

    
    public function lookupTaxiAction_bk()
    {
        $sTaxiCode = $this->params()->fromQuery('taxi_code');

        $infoData = array();
        if (!empty($sTaxiCode)) {
            $aFilter = array(
                'company_id'            => $this->CurrentAccount()->company_id,
                'taxi_code'             => $sTaxiCode,
            );
            $infoData = $this->taxiTable->getInfoTrans($aFilter);
        }

        $optionProvince = $this->CommonOption()->optionProvince();

        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoData'              => $infoData,
            'optionProvince'        => $optionProvince,
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }
    
    
    
    public function lookupTaxiAction()
    {
        $sTaxiCode = $this->params()->fromQuery('taxi_code');
        $sTaxiCode = trim($sTaxiCode);
        
        $infoTaxi = $this->infoTaxi($sTaxiCode);
        $optionProvince = $this->CommonOption()->optionProvince();
        
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoData'              => $infoTaxi,
            'optionProvince'        => $optionProvince,
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }
    
    
    public function lookupDriverAction()
    {
        $sDriverCode = $this->params()->fromQuery('driver_code');
        $sDriverCode = trim($sDriverCode);
        
        $infoDriver = $this->infoDriver($sDriverCode);
        
        $optionProvince = $this->CommonOption()->optionProvince();
        
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'infoData'              => $infoDriver,
            'optionProvince'        => $optionProvince,
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }

    protected function validateCard($aData)
    {
        $sCardNumber = trim($aData['card_number']);
        if (strlen($sCardNumber) == 10) {
            $iCompanyId = $this->CurrentAccount()->company_id;
            $infoCompany = $this->companyTable->getData($iCompanyId);

            $sCardPrefix = !empty($infoCompany['card_prefix']) ? $infoCompany['card_prefix'] : '120793';
            $aData['card_number'] = $sCardPrefix . $sCardNumber;
        }

        $sCardToken = $this->cardManager->encrypt($aData);
        $infoCard = $this->cardInfoTable->getDataByToken($sCardToken);
        
        $aResult = [];
        if ( isset($infoCard['id']) ) {
            $aFilter = array(
                'card_id' => $infoCard['id'],
                'amount' => $aData['amount']
            );
            $aValidData = $this->cardInfoTable->validPayment($aFilter);

            if (isset($aValidData['result']) && $aValidData['result'] == 0) {
                $aResult = [
                    'result' => 0,
                    'data' => $infoCard
                ];
            } else {
                $aResult = $aValidData;
            }
        } else {
            $aResult = [
                'result' => -1,
                'message' => 'Không tìm thấy thông tin thẻ',
            ];
        }

        return $aResult;
    }
    
    protected function infoTaxi($sTaxiCode)
    {
        $infoTaxi = [];
        if ( !empty($sTaxiCode) ) {
            $aData = [
                'company_id'    => $this->CurrentAccount()->company_id,
                //'province_id'   => 2,
                'taxi_code'     => $sTaxiCode
            ];
            
            $oClient = new Client();
            $oClient->setOptions(array(
                'sslverifypeer' => false
            ));
            
            $sUrl = getenv('TAXI_API_BASE_URL') . '/vv4/internal/taxi/info';
            $oClient->setUri($sUrl);
            $oClient->setMethod('POST');
            $oClient->setParameterPost($aData);
            
            $oResponse = $oClient->send();
            $sResultResponse = $oResponse->getBody();
            if ( !empty($sResultResponse) ) {
                $aResult = json_decode($sResultResponse, true);
                if ( isset($aResult['error']) && $aResult['error'] == 0 ) {
                    $aDataTaxi = $aResult['data'][0];
                    
                    if ( isset($aDataTaxi['taxi_id']) && $aDataTaxi['taxi_id'] > 0 ) {
                        $aData = [];
                        $aData['name']              = isset($aDataTaxi['name'])            ? trim($aDataTaxi['name'])         : '';
                        $aData['driver_id']         = isset($aDataTaxi['driver_id'])       ? (int)$aDataTaxi['driver_id']     : 0;
                        $aData['taxi_id_mlo']       = isset($aDataTaxi['taxi_id'])         ? (int)$aDataTaxi['taxi_id']       : 0;
                        $aData['brand_id']          = isset($aDataTaxi['brand_id'])        ? (int)$aDataTaxi['brand_id']      : 0;
                        $aData['taxi_level']        = isset($aDataTaxi['taxi_level'])      ? (int)$aDataTaxi['taxi_level']    : 1;
                        $aData['taxi_code']         = isset($aDataTaxi['taxi_code'])       ? trim($aDataTaxi['taxi_code'])    : '';
                        $aData['taxi_type']         = isset($aDataTaxi['taxi_type'])       ? (int)$aDataTaxi['taxi_type']     : 1;
                        $aData['company_id']        = isset($aDataTaxi['company_id'])      ? (int)$aDataTaxi['company_id']    : 0;
                        $aData['province_id']       = isset($aDataTaxi['province_id'])     ? (int)$aDataTaxi['province_id']   : 0;
                        $aData['taxi_serial']       = isset($aDataTaxi['taxi_serial'])     ? trim($aDataTaxi['taxi_serial'])  : '';
                        $aData['status']            = isset($aDataTaxi['status'])          ? (int)$aDataTaxi['status']        : 1;
                        $aData['team_id']           = isset($aDataTaxi['team_id'])         ? (int)$aDataTaxi['team_id']       : 0;
                        $aData['is_tester']         = isset($aDataTaxi['is_tester'])       ? (int)$aDataTaxi['is_tester']     : 0;
                        $aData['is_deleted']        = isset($aDataTaxi['is_deleted'])      ? (int)$aDataTaxi['is_deleted']    : 0;
                        
                        $id = 0;
                        $infoTaxi = $this->taxiTable->getDataV3($aData);
                        if ( isset($infoTaxi['id']) ) {
                            $id = $infoTaxi['id'];
                            $this->taxiTable->update($infoTaxi['id'], $aData);
                        }
                        else {
                            $id = $this->taxiTable->add($aData);
                        }
                        
                        $infoTaxi = $this->taxiTable->getData($id);
                    }
                    
                }
            }
        }
        
        return $infoTaxi;
    }
    
    protected function infoDriver($sDriverCode)
    {
        $infoDriver = [];
        if ( !empty($sDriverCode) ) {
            $aData = [
                'company_id'    => $this->CurrentAccount()->company_id,
                //'province_id'   => 2,
                'driver_code'   => $sDriverCode
            ];
            
            $oClient = new Client();
            $oClient->setOptions(array(
                'sslverifypeer' => false
            ));
            
            $sUrl = getenv('TAXI_API_BASE_URL') . '/vv4/internal/driver/info';
            $oClient->setUri($sUrl);
            $oClient->setMethod('POST');
            $oClient->setParameterPost($aData);
            
            
            $oResponse = $oClient->send();
            $sResultResponse = $oResponse->getBody();
            if ( !empty($sResultResponse) ) {
                $aResult = json_decode($sResultResponse, true);
                if ( isset($aResult['error']) && $aResult['error'] == 0 ) {
                    $aDataDriver = $aResult['data'][0];
                    
                    if ( isset($aDataDriver['driver_id']) && $aDataDriver['driver_id'] > 0 ) {
                        $aData = [];
                        $aData['phone']             = isset($aDataDriver['phone'])           ? trim($aDataDriver['phone'])        : '';
                        $aData['taxi_id']           = isset($aDataDriver['taxi_id'])         ? (int)$aDataDriver['taxi_id']       : null;
                        $aData['driver_id_mlo']     = isset($aDataDriver['driver_id'])       ? (int)$aDataDriver['driver_id']     : null;
                        $aData['fullname']          = isset($aDataDriver['fullname'])        ? trim($aDataDriver['fullname'])     : '';
                        $aData['driver_code']       = isset($aDataDriver['driver_code'])     ? trim($aDataDriver['driver_code'])  : '';
                        $aData['driver_type']       = isset($aDataDriver['driver_type'])     ? (int)$aDataDriver['driver_type']   : 1;
                        $aData['company_id']        = isset($aDataDriver['company_id'])      ? (int)$aDataDriver['company_id']    : 0;
                        $aData['province_id']       = isset($aDataDriver['province_id'])     ? (int)$aDataDriver['province_id']   : 0;
                        $aData['status']            = isset($aDataDriver['status'])          ? (int)$aDataDriver['status']        : 0;
                        $aData['team_id']           = isset($aDataDriver['team_id'])         ? (int)$aDataDriver['team_id']       : 0;
                        $aData['is_tester']         = isset($aDataDriver['is_tester'])       ? (int)$aDataDriver['is_tester']     : 0;
                        $aData['is_deleted']        = isset($aDataDriver['is_deleted'])      ? (int)$aDataDriver['is_deleted']    : 0;
                        
                        $id = 0;
                        $infoDriver = $this->driverTable->getDataV3($aData);
                        if ( isset($infoDriver['id']) ) {
                            $id = $infoDriver['id'];
                            $this->driverTable->update($infoDriver['id'], $aData);
                        }
                        else {
                            $id = $this->driverTable->add($aData);
                        }
                        
                        $infoDriver = $this->driverTable->getData($id);
                    }
                    
                }
            }
        }
        
        return $infoDriver;
    }

}