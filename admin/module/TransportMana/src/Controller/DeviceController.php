<?php
namespace TransportMana\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class DeviceController extends AbstractActionController
{
    public function indexAction()
    {
        return new ViewModel();
    }
}

