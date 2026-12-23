<?php
namespace Account\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Account\Model\FunctionsTable;
use Account\Model\RoleFunctionTable;

class PermissionController extends AbstractActionController
{
    private $functionsTable;
    private $roleFunctionTable;
    
    public function __construct(FunctionsTable $functionsTable, RoleFunctionTable $roleFunctionTable)
    {
        $this->functionsTable       = $functionsTable;
        $this->roleFunctionTable    = $roleFunctionTable;
    }
    
    public function indexAction()
    {
        /*
        if ($this->CurrentAccount()->super_admin != 1) {
            return $this->redirect()->toRoute('home');
            exit();
        }
        */
        
        if ( $this->getRequest()->isPost() ) {
            
            $aDataPost = $this->params()->fromPost();
            
            $iRoleId = isset($aDataPost['role_id']) ? (int)$aDataPost['role_id'] : 0;
            if ( $iRoleId > 0 ) {
                $aFunction    = $aDataPost['permissions'];
                $this->updateRoleFunction($iRoleId, $aFunction);
                
                $this->flashMessenger()->addSuccessMessage('Cập nhật thành công');
                
                $sUrl = '/account/permission?role_id='. $iRoleId;
                return $this->redirect()->toUrl($sUrl);
            }
        }
        
        $iRoleId = (int)$this->params()->fromQuery('role_id', 0);
        $aResult = $this->getListFunction();
        
        
        $aFilterOption = array(
            'company_id'    => $this->CurrentAccount()->company_id,
            'province_id'   => $this->CurrentAccount()->province_id,
            'agency_id'     => $this->CurrentAccount()->id,
            'role_id'       => $this->CurrentAccount()->role_id,
            'super_admin'   => $this->CurrentAccount()->super_admin,
            'lead_group'    => $this->CurrentAccount()->lead_group,
        );
        $optionRole = $this->AccountOption()->optionRole($aFilterOption);
        
        
        $aRoleFunction = array();
        $aFilterFunction = array(
            'role_id'      => $iRoleId,
            'is_active'     => 1
        );
        $aTmpResult = $this->roleFunctionTable->getList($aFilterFunction);
        foreach ($aTmpResult as $item) {
            $aRoleFunction[] = $item['function_id'];
        }
        
        return new ViewModel([
            'iRoleId'           => $iRoleId,
            'aResult'           => $aResult,
            'optionRole'        => $optionRole,
            'aRoleFunction'     => $aRoleFunction
        ]);
    }
    
    protected function updateRoleFunction($iRoleId,  $aFunction)
    {
        if ( $iRoleId > 0 && is_array($aFunction) ) {
            
            $this->roleFunctionTable->updateInActive($iRoleId);
            
            foreach ( $aFunction as $iFunctionId ) {
                
                if ( $iFunctionId > 0 ) {
                    $aData = array(
                        'role_id'       => $iRoleId,
                        'function_id'   => $iFunctionId,
                        'is_active'     => 1
                    );
                    
                    $infoData = $this->roleFunctionTable->getDataV3($aData);
                    if ( isset($infoData['id']) ) {
                        $this->roleFunctionTable->update($infoData['id'], ['is_active' => 1]);
                    }
                    else {
                        $this->roleFunctionTable->add($aData);
                    }
                    
                }
            }
            
        }
    }
    
    protected function getListFunction()
    {
        $aResult = [];
        $infoAccount = $this->CurrentAccount();
        $aFunction = $this->functionsTable->getList($infoAccount);
        
        foreach ($aFunction as $item) {
            $item = (array)$item;
            if ( (int)$item['parent_id'] == 0 ) {
                $aResult[] = $item;
            }
            else {
                $this->processChild($aResult, $item);
            }
        }
        
        return $aResult;
    }
    
    protected function processChild(&$aData, $item)
    {
        $iTotal = count($aData);
        for ($i=0; $i<$iTotal; $i++) {
            if ( $aData[$i]['id'] == $item['parent_id'] ) {
                $aData[$i]['child'][] = $item;
                break;
            }
            elseif ( isset($aData[$i]['child']) ) {
                $this->processChild($aData[$i]['child'], $item);
            }
        }
        
        return $aData;
    }
}

