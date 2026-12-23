<?php

namespace CardPartner;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'router' => [
        'routes' => [

            'card-partner' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/card-partner',
                    'defaults' => [
                        'controller' => Controller\CardPartnerController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
                    'payment' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/payment',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'payment',
                            ],
                        ],
                    ],
                    
                    'history' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/history',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'history',
                            ],
                        ],
                    ],
                    
                    'invoice' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/invoice',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'invoice',
                            ],
                        ],
                    ],
                    
                    'update-invoice' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/update-invoice',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'updateInvoice',
                            ],
                        ],
                    ],
                    
                    'update-limit' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/update-limit',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'updateLimit',
                            ],
                        ],
                    ],
                    
                    'search-select' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-select',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'searchSelect',
                            ],
                        ],
                    ],
                    
                    'search-partner' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-partner',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'searchPartner',
                            ],
                        ],
                    ],
                    
                    'frm-search-partner' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/frm-search-partner',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'frmSearchPartner',
                            ],
                        ],
                    ],
                    
                    'search-publish' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-publish',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'searchPublish',
                            ],
                        ],
                    ],
                    
                    'info-partner' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/info-partner',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'infoPartner',
                            ],
                        ],
                    ],
                    
                    'check-partner-code' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/check-partner-code',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'checkPartnerCode',
                            ],
                        ],
                    ],
                    
                    'cpcommon' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cpcommon[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPCommonController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'contract' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/contract[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPContractController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'statement' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/statement[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\StatementController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'cp-file' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cp-file[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPFileController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    
                    'register-info' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/register-info[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\RegisterInfoController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    
                    'request-update' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/request-update[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\RequestUpdateController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'filter-data' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/filter-data[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\FilterDataController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'payment' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/payment[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PaymentController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'import-cp' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/import-cp[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ImportCPController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'import-contract' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/import-contract[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ImportContractController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'change-sale-code' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/change-sale-code[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ChangeSaleCodeController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'contract-req-upd' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/contract-req-upd[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ContractReqUpdController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                ]
                
            ],


        ],
    ],

    'controllers' => [
        'factories' => [
            Controller\CardPartnerController::class         => Controller\Factory\CardPartnerControllerFactory::class,
            Controller\EnterpriseController::class          => Controller\Factory\EnterpriseControllerFactory::class,
            Controller\PersonalController::class            => Controller\Factory\PersonalControllerFactory::class,
            Controller\CPCommonController::class            => Controller\Factory\CPCommonControllerFactory::class,
            Controller\CPContractController::class          => Controller\Factory\CPContractControllerFactory::class,
            Controller\StatementController::class           => Controller\Factory\StatementControllerFactory::class,
            Controller\CPFileController::class              => Controller\Factory\CPFileControllerFactory::class,
            Controller\RegisterInfoController::class        => Controller\Factory\RegisterInfoControllerFactory::class,
            Controller\RequestUpdateController::class       => Controller\Factory\RequestUpdateControllerFactory::class,
            Controller\FilterDataController::class          => Controller\Factory\FilterDataControllerFactory::class,
            Controller\PaymentController::class             => Controller\Factory\PaymentControllerFactory::class,
            Controller\ImportCPController::class            => Controller\Factory\ImportCPControllerFactory::class,
            Controller\ImportContractController::class      => Controller\Factory\ImportContractControllerFactory::class,
            Controller\ChangeSaleCodeController::class      => Controller\Factory\ChangeSaleCodeControllerFactory::class,
            Controller\ContractReqUpdController::class      => Controller\Factory\ContractReqUpdControllerFactory::class,
        ],
    ],

    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\CardPartnerOptionPlugin::class => Controller\Plugin\Factory\CardPartnerOptionPluginFactory::class,
        ],
        'aliases' => [
            'CardPartnerOption' => Controller\Plugin\CardPartnerOptionPlugin::class,
        ],
    ],

    'service_manager' => [
        'factories' => [
            Model\CardPartnerTable::class               => Model\Factory\CardPartnerTableFactory::class,
            Model\CardPartnerPaymentTable::class        => Model\Factory\CardPartnerPaymentTableFactory::class,
            Model\CardPartnerStatusTable::class         => Model\Factory\CardPartnerStatusTableFactory::class,
            Model\CardPartnerContractTable::class       => Model\Factory\CardPartnerContractTableFactory::class,
            Model\CardPartnerStatementTable::class      => Model\Factory\CardPartnerStatementTableFactory::class,
            Model\StatementDateTable::class             => Model\Factory\StatementDateTableFactory::class,
            Model\CardPartnerFileTable::class           => Model\Factory\CardPartnerFileTableFactory::class,
            Model\ContractStatusTable::class            => Model\Factory\ContractStatusTableFactory::class,
            Model\CPRegisterTable::class                => Model\Factory\CPRegisterTableFactory::class,
            Model\CPReqUpdTable::class                  => Model\Factory\CPReqUpdTableFactory::class,
            Model\CPActionLogTable::class               => Model\Factory\CPActionLogTableFactory::class,
            Model\ImportCPDetailTable::class            => Model\Factory\ImportCPDetailTableFactory::class,
            Model\ImportContractDetailTable::class      => Model\Factory\ImportContractDetailTableFactory::class,
            Model\LogChangeSaleCodeTable::class         => Model\Factory\LogChangeSaleCodeTableFactory::class,
            Model\ContractReqUpdTable::class            => Model\Factory\ContractReqUpdTableFactory::class,
        ]
    ],

    'view_manager' => [
        'template_path_stack' => [
            'card-partner' => __DIR__ . '/../view',
        ],
    ],

];
