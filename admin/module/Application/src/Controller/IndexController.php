<?php

/**
 * @see       https://github.com/laminas/laminas-mvc-skeleton for the canonical source repository
 * @copyright https://github.com/laminas/laminas-mvc-skeleton/blob/master/COPYRIGHT.md
 * @license   https://github.com/laminas/laminas-mvc-skeleton/blob/master/LICENSE.md New BSD License
 */

declare(strict_types=1);

namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Application\Model\DashboardStatisticModel;
use Laminas\Http\Client;
use Account\Model\AgencyTable;


class IndexController extends AbstractActionController
{
 
    private $dashboardStatistic;
    private $agencyTable;
    
    public function __construct(DashboardStatisticModel $dashboardStatistic, AgencyTable $agencyTable)
    {
        $this->dashboardStatistic            = $dashboardStatistic;       
        $this->agencyTable                   = $agencyTable;
    }
    
    public function indexAction()
    {
       
 
  
        
        
        
        
        //$this->createInvoice();
        //exit();
        
        
        
        // -----------------------------------
        
        
        
        /*
        $sContent = $oResponse->getContent();
        if ( !empty($sContent) ) {
            $aResult = json_decode($sContent, true);
            echo "<pre>";
            print_r($aResult);
            echo "</pre>";
        }
        */
        
        //echo time(); exit();
        
  
        
        //exit();
        
        //$sSignature = '9BULS4W1AY|10000|2';
        
        /*
         
        //$oMongoClient = new Client('mongodb://127.0.0.1:27017/?compressors=disabled&gssapiServiceName=mongodb');
        $oMongoClient = new Client('mongodb://127.0.0.1:27017/');
        $collection = $oMongoClient->demo->beers;
        
        $result = $collection->insertOne( [ 'name' => 'Hinterland2', 'brewery' => 'BrewDog2' ] );
        echo "Inserted with Object ID '{$result->getInsertedId()}'";
        
        */
        
        //echo "Staging 1";
  
        
        $aFilter = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'agency_id'     => $this->CurrentAccount()->id,
        );
        $infoDashboard = $this->dashboardStatistic->getCurrentDashboardv02($aFilter);
        
        
        return new ViewModel(array(
            'infoDashboard' => $infoDashboard,
        ));
    }
    
    public function notifyAction()
    {
        $this->infoAccount = $this->CurrentAccount();
        $aNotify = $this->agencyTable->getNotify($this->infoAccount);
        
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'aNotify'                  => $aNotify,
        ));
        $viewModel->setTerminal(true);
        return $viewModel;
    }
    
    
}
