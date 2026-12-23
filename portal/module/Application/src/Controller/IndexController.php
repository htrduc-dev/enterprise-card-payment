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
use Application\Model\ImageTable;

class IndexController extends AbstractActionController
{
    private $imageTable;

    public function __construct(ImageTable $imageTable)
    {
        $this->imageTable = $imageTable;
    }
    // -----------------------------
    public function indexAction()
    {
        $aFilter = array(
            'company_id'        => $this->CurrentAccount()->company_id,
        );

        $aData = $this->imageTable->getList($aFilter);

        // echo "<pre>";
        // print_r($aData);
        // echo "</pre>";
        // exit();

        $the_first = null;
        if (count($aData) > 0) {
            $the_first = $aData[0];
        }

        unset($aData[0]);

        return new ViewModel([
            'the_first'         => $the_first,
            'aData'             => $aData,
        ]);
    }

}
