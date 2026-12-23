<?php
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Account\Model\FunctionsTable;
use Laminas\Session\Container;

class MainMenu extends AbstractHelper
{
    private $functionsTable;
    
    public function __construct(FunctionsTable $functionsTable)
    {
        $this->functionsTable = $functionsTable;
    }
    
    public function __invoke()
    {
        $iCurrentId = 0;
        $sessionContainerInitPage = new Container('initPage');
        $aFilterMenu = array(
            'controller' => $sessionContainerInitPage->controllerName,
            'action' => $sessionContainerInitPage->actionName
        );
        $infoCurrentMenu = $this->functionsTable->getDataV2($aFilterMenu);
        
        $iCurrentId = isset($infoCurrentMenu['id'])         ? (int)$infoCurrentMenu['id']           : 0;
        $iFocusId   = isset($infoCurrentMenu['focus_id'])   ? (int)$infoCurrentMenu['focus_id']     : 0;
        $iLevelOne  = isset($infoCurrentMenu['level_one'])  ? (int)$infoCurrentMenu['level_one']    : 0;
        $iLevelTwo  = isset($infoCurrentMenu['level_two'])  ? (int)$infoCurrentMenu['level_two']    : 0;
        
        $oGlobalAccount = new Container('globalAccount');
        $aFilterMenu = array(
            'company_id' => $oGlobalAccount->company_id,
            'role_id' => $oGlobalAccount->role_id,
            'super_admin' => $oGlobalAccount->super_admin,
        );
        $aMenu = $this->functionsTable->getListMenu($aFilterMenu);
        
        $aResult = array();
        foreach ($aMenu as $item) {
            
            $item['open'] = '';
            if ( $item['parent_id'] == 0 ) {
                if ( $item['id'] == $iLevelOne ) $item['open'] = 'open';
            }
            else {
                if ( $item['id'] == $iLevelTwo ) $item['open'] = 'open';
            }
            
            if ( $item['id'] == $iCurrentId )   $item['current'] = 1;
            else                                $item['current'] = 0;
            
            if ( $item['id'] == $iFocusId )     $item['focus'] = 1;
            else                                $item['focus'] = 0;
            
            if ( $item['parent_id'] == 0 )      $aResult[] = $item;
            else                                $this->processChild($aResult, $item);
        }
        
        /*
        echo "<pre>";
        print_r($aResult);
        echo "</pre>";
        exit();
        */
        
        return $aResult;
    }
    
    private function processChild(&$aData, $aChild)
    {
        foreach ($aData as &$item) {
            if ( $item['id'] == $aChild['parent_id'] ) {
                $item['child'][] = $aChild;
                break;
            }
            elseif ( isset($item['child']) ) {
                $this->processChild($item['child'], $aChild);
            }
        }
        return $aData;
    }
}

