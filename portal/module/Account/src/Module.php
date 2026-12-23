<?php

namespace Account;

use Laminas\Mvc\MvcEvent;
use Laminas\Mvc\Controller\AbstractActionController;
use Account\Controller\AuthController;
use Account\Service\AuthManager;
use Laminas\Session\Container;
use Application\Controller\UserManualController;

class Module
{
    public function getConfig(): array
    {
        return include __DIR__ . '/../config/module.config.php';
    }

    public function onBootstrap(MvcEvent $event)
    {

        $eventManager = $event->getApplication()->getEventManager();
        $sharedEventManager = $eventManager->getSharedManager();
        $sharedEventManager->attach(AbstractActionController::class, MvcEvent::EVENT_DISPATCH, [$this, 'onDispatch'], 100);
    }

    public function onDispatch(MvcEvent $event)
    {
        $controller = $event->getTarget();
        $sControllerName = $event->getRouteMatch()->getParam('controller', null);
        $sActionName = $event->getRouteMatch()->getParam('action', null);
        //echo $sControllerName .' - '. $sActionName;
        
        // Convert dash-style action name to camel-case.
        $sActionName = str_replace('-', '', lcfirst(ucwords($sActionName, '-')));
        $sessionContainerInitPage = new Container('initPage');
        $sessionContainerInitPage->controllerName = $sControllerName;
        $sessionContainerInitPage->actionName = $sActionName;
        
        //echo UserManualController::class .' - '. $sControllerName; exit();

        if ( ( $sControllerName != AuthController::class ) && ( $sControllerName != UserManualController::class )
        ) {
            
            $authManager = $event->getApplication()->getServiceManager()->get(AuthManager::class);
            $iResult = $authManager->checkLogin();
            
            //echo "Check Auth - ". $iResult; exit();
            
            if ($iResult == AuthManager::ACCESS_DENIED) {
                return $controller->redirect()->toRoute('login');
            }

            $authManager->writeSessionContainer();
            $authManager->clearStaffListSession($sControllerName, $sessionContainerInitPage);
            $iResult = $authManager->filterPermission($sControllerName, $sActionName);
            
            if ($iResult == AuthManager::ACCESS_DENIED) {
                return $controller->redirect()->toRoute('login');
            } 
            elseif ( $iResult == AuthManager::AUTH_REQUIRED ) {
                
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    echo 'ACCESS_DENIED';
                    exit;
                } 
                else {
                    return $controller->redirect()->toRoute('not-authorized');
                    exit();
                }
                
            }
        }
    }
}
