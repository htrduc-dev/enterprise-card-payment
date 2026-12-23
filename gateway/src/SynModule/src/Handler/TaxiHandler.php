<?php
namespace SynModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use SynModule\Model\TaxiTable;

class TaxiHandler implements RequestHandlerInterface
{
    private $taxiTable;
    
    public function __construct(TaxiTable $taxiTable)
    {
        $this->taxiTable        = $taxiTable;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aParam = $oRequest->getParsedBody();
        
        return new JsonResponse(array("error" => 0, "errMsg" => 'Tạm đóng luồng đồng bộ'));
       
        /*
        $aData = [];
        $aData['name']              = isset($aParam['name'])            ? $aParam['name']               : '';
        $aData['driver_id']         = isset($aParam['driver_id'])       ? (int)$aParam['driver_id']     : null;
        $aData['taxi_id_mlo']       = isset($aParam['taxi_id'])         ? (int)$aParam['taxi_id']       : null;
        $aData['brand_id']          = isset($aParam['brand_id'])        ? (int)$aParam['brand_id']      : null;
        $aData['taxi_level']        = isset($aParam['taxi_level'])      ? (int)$aParam['taxi_level']    : 1;
        $aData['taxi_code']         = isset($aParam['taxi_code'])       ? trim($aParam['taxi_code'])    : '';
        $aData['taxi_type']         = isset($aParam['taxi_type'])       ? (int)$aParam['taxi_type']     : 1;
        $aData['company_id']        = isset($aParam['company_id'])      ? (int)$aParam['company_id']    : null;
        $aData['province_id']       = isset($aParam['province_id'])     ? (int)$aParam['province_id']   : null;
        $aData['taxi_serial']       = isset($aParam['taxi_serial'])     ? trim($aParam['taxi_serial'])  : '';
        $aData['status']            = isset($aParam['status'])          ? (int)$aParam['status']        : 1;
        $aData['team_id']           = isset($aParam['team_id'])         ? (int)$aParam['team_id']       : 0;
        $aData['is_tester']         = isset($aParam['is_tester'])       ? (int)$aParam['is_tester']     : 0;
        $aData['is_deleted']        = isset($aParam['is_deleted'])      ? (int)$aParam['is_deleted']    : 0;
        
        if( empty($aData['taxi_code']) )
        {
            return new JsonResponse(array("error"=>1, "errMsg" => 'Taxi serial Error !!'));
        }
        else
        {
            $aTaxi = $this->taxiTable->getDataByTaxiCode($aData['taxi_code']);
            if( isset($aTaxi['id']) )
            {
                if($aData['is_deleted'] == 1)
                {
                    $aData['deleted_at']    = date('Y-m-d H:i:s');
                    $this->taxiTable->update($aTaxi['id'], $aData);
                    return new JsonResponse(array("error"=>0, "errMsg" => 'Deleted success!!'));
                }
                else
                {
                    
                    $this->taxiTable->update($aTaxi['id'], $aData);
                    return new JsonResponse(array("error"=>0, "errMsg" => 'Update success!!'));
                }
            }
            else
            {
                if($aData['is_deleted'] == 1)
                {
                    return new JsonResponse(array("error"=>0, "errMsg" => 'taxi serial Khong ton tai !!'));
                }
                else
                {
                    $taxi_id = $this->taxiTable->add($aData);
                    return new JsonResponse(array("error"=>0, "errMsg" => 'Insert success '.$taxi_id));
                }
            }
            
        }
        */
        
    }
}

