<?php
namespace Account;

use Laminas\Mvc\MvcEvent;
use Laminas\Mvc\Controller\AbstractActionController;
use Account\Controller\AuthController;
use Account\Service\AuthManager;
use Laminas\Session\Container;
use Application\Controller\CJStatementController;

class Module
{
    public function getConfig() : array
    {
        return include __DIR__ . '/../config/module.config.php';
    }
    
    public function onBootstrap(MvcEvent $event)
    {
        $eventManager = $event->getApplication()->getEventManager();
        $eventManager->attach(MvcEvent::EVENT_DISPATCH_ERROR, function($e) {
            //header('Location: /not-found');
            //exit();
        });
      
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
        $sessionContainerInitPage->controllerName   = $sControllerName;
        $sessionContainerInitPage->actionName       = $sActionName;
        
        
        if ( $sControllerName != AuthController::class && $sControllerName != CJStatementController::class ) {
            
            $authManager = $event->getApplication()->getServiceManager()->get(AuthManager::class);
            
            $iResult = $authManager->checkLogin();
            if ( $iResult != AuthManager::ACCESS_GRANTED ) {
                return $controller->redirect()->toRoute('login');
            }
            
            $authManager->writeSessionContainer();
            
            $iResult = $authManager->filterPermission($sControllerName, $sActionName);
            
            if ( $iResult == AuthManager::ACCESS_DENIED  ) {
                return $controller->redirect()->toRoute('login');
            }
            elseif ( $iResult == AuthManager::AUTH_REQUIRED ) {
                if ( isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' ) {
                    echo -1;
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

