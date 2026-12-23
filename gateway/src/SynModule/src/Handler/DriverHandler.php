<?php
namespace SynModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use SynModule\Model\DriverTable;

class DriverHandler implements RequestHandlerInterface
{
    private $driverTable;
    
    public function __construct(DriverTable $driverTable)
    {
        $this->driverTable        = $driverTable;
    }
    
    public function handle(ServerRequestInterface $oRequest): ResponseInterface
    {
        $aParam = $oRequest->getParsedBody();
       
        return new JsonResponse(array("error"=>0, "errMsg" => 'Tạm đóng luồng đồng bộ'));
        
        /*
        
        $aData = [];
        $aData['phone']             = isset($aParam['phone'])           ? trim($aParam['phone'])        : '';
        $aData['taxi_id']           = isset($aParam['taxi_id'])         ? (int)$aParam['taxi_id']       : null;
        $aData['driver_id_mlo']     = isset($aParam['driver_id'])       ? (int)$aParam['driver_id']     : null;
        $aData['fullname']          = isset($aParam['fullname'])        ? trim($aParam['fullname'])     : '';
        $aData['driver_code']       = isset($aParam['driver_code'])     ? trim($aParam['driver_code'])  : '';
        $aData['driver_type']       = isset($aParam['driver_type'])     ? (int)$aParam['driver_type']   : 1;
        $aData['company_id']        = isset($aParam['company_id'])      ? (int)$aParam['company_id']    : 0;
        $aData['province_id']       = isset($aParam['province_id'])     ? (int)$aParam['province_id']   : 0;
        $aData['status']            = isset($aParam['status'])          ? (int)$aParam['status']        : 0;
        $aData['team_id']           = isset($aParam['team_id'])         ? (int)$aParam['team_id']       : 0;
        $aData['is_tester']         = isset($aParam['is_tester'])       ? (int)$aParam['is_tester']     : 0;
        $aData['is_deleted']        = isset($aParam['is_deleted'])      ? (int)$aParam['is_deleted']    : 0;
        
        if(  empty($aData['driver_code']) )
        {
            return new JsonResponse(array("error"=>1, "errMsg" => 'Driver Code Error !!'));
        }
        else
        {
            $aDriver = $this->driverTable->getDataByDriverCode($aData['driver_code']);
            //$aDriver = $this->driverTable->getDataByDriverIdMlo($aData['driver_id_mlo']);
            if( isset($aDriver['id']) )
            {
                if($aData['is_deleted'] == 1)
                {
                    //$aData['phone']            = $aData['phone'].'-'.$aDriver['id'];
                    //$aData['driver_code']      = $aData['driver_code'].'-'.$aDriver['id'];
                    //$aData['company_id']       = 0;
                    //$aData['status']           = 0;
                    $aData['deleted_at'] = date('Y-m-d H:i:s');
                    $this->driverTable->update($aDriver['id'], $aData);
                    return new JsonResponse(array("error"=>0, "errMsg" => 'Deleted success!!'));
                }
                else
                {
                    $this->driverTable->update($aDriver['id'], $aData);
                    return new JsonResponse(array("error"=>0, "errMsg" => 'Updated success !!'));
                }
            }
            else
            {
                if($aData['is_deleted'] == 1)
                {
                    return new JsonResponse(array("error"=>0, "errMsg" => 'Driver code Khong ton tai !!'));
                }
                else
                {
                    $aDriver = $this->driverTable->add($aData);
                    return new JsonResponse(array("error"=>0, "driver_id" => 'Insert success '.$aDriver));
                }
            }
            
            
        }
        */
        
    }
}

