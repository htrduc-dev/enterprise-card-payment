<?php

namespace Setting\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use MongoDB\Client;
use MongoDB\Collection;
use Setting\Model\FunctionTable;
use Laminas\View\Model\JsonModel;

class LogSystemController extends AbstractActionController
{
    private $aGlobalConfig;
    private $_db;
    private $functionTable;

    public function __construct($aGlobalConfig, FunctionTable $functionTable)
    {
        $this->aGlobalConfig            = $aGlobalConfig;
        $this->functionTable            = $functionTable;

        $aConfig = $this->aGlobalConfig['mongodb'];
        $uriMongoDbClient  = 'mongodb://' . $aConfig['host'] . ':' . $aConfig['port'] . '/';

        try {
            $oMongoDbClient = new Client($uriMongoDbClient);
            $this->_db = $oMongoDbClient->mllDb;
        } catch (\Exception $e) {
            $this->_db = false;
        }
    }

    public function indexAction()
    {
        echo "Log System";
        exit();
    }

    public function loginAdminAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'username'      => $this->params()->fromQuery('username', ''),
        );

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $collection = $this->_db->agencyLogin;

        $aFilterDB = [
            'company_id' => $this->CurrentAccount()->company_id
        ];
        if (!empty($aFilter['username'])) {
            $aFilterDB['username'] = $aFilter['username'];
        }
        $aOptions = [
            'sort'      => ['time' => -1],
            'limit'     => $iLimit,
            'skip'      => $iOffset
        ];

        $aResult = $collection->find($aFilterDB, $aOptions);

        $cursorTotal = $collection->aggregate([
            [
                '$match' => $aFilterDB
            ],
            [
                '$group' => ['_id' => NULL, 'count' => ['$sum' => 1]]
            ],
        ]);

        $iTotal = 0;
        foreach ($cursorTotal as $itemTotal) {
            if (isset($itemTotal['count'])) {
                $iTotal = (int)$itemTotal['count'];
            }
        }
        // var_dump($aFilter);
        // exit;
        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'iLimit'                => $iLimit,
            'iPage'                 => $iPage,
            'aResult'               => $aResult,
            'iTotal'                => $iTotal,
        ]);
    }

    public function loginPortalAction()
    {
    }

    public function operateAdminAction()
    {
        $infoAccount = $this->CurrentAccount();
        $aFilter = array(
            'username'          => $this->params()->fromQuery('username', ''),
            'session_id'        => $this->params()->fromQuery('session_id', ''),
            'function_id'       => $this->params()->fromQuery('function_id'),
            'from-date'         => $this->params()->fromQuery('from-date', ''),
            'to-date'           => $this->params()->fromQuery('to-date', ''),

        );

        $aFunctionOption = $this->functionTable->virtualFunctionNameOption();
        $aFunction = array();
        $sFunctionName = '';
        if (isset($aFilter['function_id']) && $aFilter['function_id'] > 0) {
            $sFunctionName = $aFunctionOption[$aFilter['function_id']];
            $aFunction[$aFilter['function_id']] = $sFunctionName;
        }

        $iLimit = (int)$this->params()->fromQuery('pagination_limit', $infoAccount['pagination_limit']);
        $iLimit = $this->CommonFunction()->processLimit($infoAccount, $iLimit);
        $aFilter['pagination_limit'] = $iLimit;
        $iPage = (int)$this->params()->fromQuery('page', 1);
        $iOffset = ($iPage - 1) * $iLimit;

        $collection = $this->_db->agencyAction;

        $aFilterDB = [
            'company_id' => $this->CurrentAccount()->company_id
        ];
        if (!empty($aFilter['username'])) {
            $aFilterDB['agency_username'] = $aFilter['username'];
        }
        if (!empty($aFilter['session_id'])) {
            $aFilterDB['session_id'] = $aFilter['session_id'];
        }
        if (isset($aFilter['function_id']) && $aFilter['function_id'] > 0) {
            $aFilterDB['function_name'] = $sFunctionName;
        }

        if (!empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $aFilterDB['$and'] = [
                ['time' => [
                    '$gte' => strtotime($aFilter['from-date']),
                ]],
                ['time' => [
                    '$lte' => strtotime($aFilter['to-date']),
                ]]
            ];
        }
        if (!empty($aFilter['from-date']) && empty($aFilter['to-date'])) {
            $aFilterDB['time'] = ['$gte' => strtotime($aFilter['from-date'])];
        }
        if (empty($aFilter['from-date']) && !empty($aFilter['to-date'])) {
            $aFilterDB['time'] = ['$lte' => strtotime($aFilter['to-date'])];
        }

        $aOptions = [
            'sort'      => ['time' => -1],
            'limit'     => $iLimit,
            'skip'      => $iOffset
        ];

        $aResult = $collection->find($aFilterDB, $aOptions);
        $cursorTotal = $collection->aggregate([
            [
                '$match' => $aFilterDB
            ],
            [
                '$group' => ['_id' => NULL, 'count' => ['$sum' => 1]]
            ],
        ]);

        $iTotal = 0;
        foreach ($cursorTotal as $itemTotal) {
            if (isset($itemTotal['count'])) {
                $iTotal = (int)$itemTotal['count'];
            }
        }

        return new ViewModel([
            'aFilter'               => $aFilter,
            'iOffset'               => $iOffset,
            'iLimit'                => $iLimit,
            'iPage'                 => $iPage,
            'aResult'               => $aResult,
            'iTotal'                => $iTotal,
            'aFunction'              => $aFunction,
        ]);
    }

    public function searchSelectAction()
    {
        $aResult = array();
        $sKeyword   = trim($this->params()->fromQuery('keyword'));
        if (!empty($sKeyword)) {
            $aResult = $this->functionTable->searchSelect($sKeyword);
        }

        return new JsonModel($aResult);
    }
}