<?php
namespace Application\Controller;

use Application\Service\SendMailer;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class UserManualController extends AbstractActionController
{
    public function indexAction()
    {
        /*
        echo "Come here";
        $sendMailer = new SendMailer();
        $sendMailer->setMailTo('htrduc@gmail.com');
        $sendMailer->setTitle('Kiem tra mail ECard');
        $sendMailer->setBody('Kiem tra mail ECard - 20251222');
        $sendMailer->sendFromPortal();
        exit();
        */

        $oViewModel = new ViewModel();
        $oViewModel->setVariables(array(
            //'oForm'             => $oForm,
            //'sMessages'         => $sMessages,
        ));
        $oViewModel->setTerminal(true);
        return $oViewModel;
    }
}

