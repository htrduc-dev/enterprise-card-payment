<?php

namespace Report;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CardPartnerController::class             => Controller\Factory\CardPartnerControllerFactory::class,
            Controller\CardTransController::class               => Controller\Factory\CardTransControllerFactory::class,
            Controller\AgencyController::class                  => Controller\Factory\AgencyControllerFactory::class,
            Controller\CPContractController::class              => Controller\Factory\CPContractControllerFactory::class,
            Controller\CardInfoController::class                => Controller\Factory\CardInfoControllerFactory::class,
            Controller\CPDebtController::class                  => Controller\Factory\CPDebtControllerFactory::class,
            Controller\DownloadStatementController::class       => Controller\Factory\DownloadStatementControllerFactory::class,
            Controller\InvoiceController::class                 => Controller\Factory\InvoiceControllerFactory::class,
        ],
    ],

    'service_manager' => [
        'factories' => [
            Model\CardPartnerReport::class              => Model\Factory\CardPartnerReportFactory::class,
            Model\CardPayTransReport::class             => Model\Factory\CardPayTransReportFactory::class,
            Model\CPStatementReport::class              => Model\Factory\CPStatementReportFactory::class,
            Model\AgencyReport::class                   => Model\Factory\AgencyReportFactory::class,
            Model\CPContractReport::class               => Model\Factory\CPContractReportFactory::class,
            Model\CardInfoReport::class                 => Model\Factory\CardInfoReportFactory::class,
            Model\CardRefundTransReport::class          => Model\Factory\CardRefundTransReportFactory::class,
            Model\CardPayOfflineReport::class           => Model\Factory\CardPayOfflineReportFactory::class,

        ]
    ],

    'view_manager' => [
        'template_path_stack' => [
            'report' => __DIR__ . '/../view',
        ],
    ],


    'router' => [
        'routes' => [

            'report' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/report',
                    'defaults' => [
                        'controller' => Controller\CardPartnerController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [

                    'card-partner' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-partner[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'card-trans' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-trans[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardTransController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'agency' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/agency[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\AgencyController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'cp-contract' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cp-contract[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPContractController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'card-info' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-info[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardInfoController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'cp-debt' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cp-debt[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPDebtController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'download-statement' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/download-statement[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\DownloadStatementController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'invoice' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/invoice[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\InvoiceController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    
                ],

            ],


        ],
    ],
];