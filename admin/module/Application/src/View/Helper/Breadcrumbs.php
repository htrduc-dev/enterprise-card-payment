<?php
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Account\Model\FunctionsTable;
use Laminas\Session\Container;

class Breadcrumbs extends AbstractHelper
{
    private $functionsTable;
    
    public function __construct(FunctionsTable $functionsTable)
    {
        $this->functionsTable = $functionsTable;
    }
    
    public function render()
    {
        $infoRootPage = $infoParentPage = null;
        $sessionContainerInitPage = new Container('initPage');
        $aFilterMenu = array(
            'controller' => $sessionContainerInitPage->controllerName,
            'action' => $sessionContainerInitPage->actionName
        );
        $infoCurrentPage = $this->functionsTable->getDataV2($aFilterMenu);
        
        if ( !isset($infoCurrentPage['id']) ) return '';
        
        $sResult = '<ol class="breadcrumb">';
        $sResult .= '    <li class="breadcrumb-item">';
        $sResult .= '       <a href="/"><i class="mdi mdi-home-outline"></i></a>';
        $sResult .= '    </li>';
        
        if ( $infoCurrentPage['parent_id'] > 0 ) {
            $sResult .= $this->getParentPage($infoCurrentPage['parent_id']);
        }
        
        $sResult .= '   <li class="breadcrumb-item active" aria-current="page">'. $infoCurrentPage['name'] .'</li>';
        $sResult .= '</ol>';
        
        return $sResult;
    }
    
    
    protected function getParentPage($id)
    {
        $sResult = '';
        $infoData = $this->functionsTable->getData($id);
        
        if ( !isset($infoData['id']) ) return '';
        
        if ( $infoData['parent_id'] > 0 ) {
            $sResult .= $this->getParentPage($infoData['parent_id']);
        }
        
        $sResult .= '<li class="breadcrumb-item" aria-current="page">';
        $sResult .= $infoData['name'];
        $sResult .= '</li>';
        return $sResult;
    }
    
    
    public function currentPage()
    {
        $sessionContainerInitPage = new Container('initPage');
        $aFilterMenu = array(
            'controller' => $sessionContainerInitPage->controllerName,
            'action' => $sessionContainerInitPage->actionName
        );
        $infoCurrentPage = $this->functionsTable->getDataV2($aFilterMenu);
        
        $sResult = ' ';
        if ( isset($infoCurrentPage['name']) ) {
            $sResult = '<h4 class="box-title">'. $infoCurrentPage['name'] .'</h4>';
        }
        
        return $sResult;
    }
}

