<?php
namespace HeadOffice;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CardPartnerController::class             => Controller\Factory\CardPartnerControllerFactory::class,
            Controller\CardBatchController::class               => Controller\Factory\CardBatchControllerFactory::class,
            Controller\CardPostpaidController::class            => Controller\Factory\CardPostpaidControllerFactory::class,
            Controller\CardPrepaidController::class             => Controller\Factory\CardPrepaidControllerFactory::class,
            Controller\VoucherCampaignController::class         => Controller\Factory\VoucherCampaignControllerFactory::class,
            Controller\VoucherController::class                 => Controller\Factory\VoucherControllerFactory::class,
            Controller\CardTransController::class               => Controller\Factory\CardTransControllerFactory::class,
            Controller\CardPartnerContractController::class     => Controller\Factory\CardPartnerContractControllerFactory::class,
            Controller\ImportCardController::class              => Controller\Factory\ImportCardControllerFactory::class,
            Controller\CPRegisterInfoController::class          => Controller\Factory\CPRegisterInfoControllerFactory::class,
            Controller\CPRequestUpdateController::class         => Controller\Factory\CPRequestUpdateControllerFactory::class,
            Controller\BusinessUnitController::class            => Controller\Factory\BusinessUnitControllerFactory::class,
            Controller\CardWarehouseController::class           => Controller\Factory\CardWarehouseControllerFactory::class,
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            Model\HOCardPartnerTable::class                 => Model\Factory\HOCardPartnerTableFactory::class,
            Model\HOCardInfoTable::class                    => Model\Factory\HOCardInfoTableFactory::class,
            Model\HOCardBatchTable::class                   => Model\Factory\HOCardBatchTableFactory::class,
            Model\HOVoucherCampaignTable::class             => Model\Factory\HOVoucherCampaignTableFactory::class,
            Model\HOVoucherTable::class                     => Model\Factory\HOVoucherTableFactory::class,
            Model\HOCardPayTransTable::class                => Model\Factory\HOCardPayTransTableFactory::class,
            Model\HOVoucherTransTable::class                => Model\Factory\HOVoucherTransTableFactory::class,
            Model\HOCardPartnerContractTable::class         => Model\Factory\HOCardPartnerContractTableFactory::class,
            Model\HOCPReqUpdTable::class                    => Model\Factory\HOCPReqUpdTableFactory::class,
            Model\HOCPRegisterTable::class                  => Model\Factory\HOCPRegisterTableFactory::class,
            Model\ImportCardTable::class                    => Model\Factory\ImportCardTableFactory::class,
            Model\HOCardWarehouseTable::class               => Model\Factory\HOCardWarehouseTableFactory::class,
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'head-office' => __DIR__ . '/../view',
        ],
    ],
    
    
    'router' => [
        'routes' => [
            
            'head-office' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/head-office',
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
                    
                   
                    'card-batch' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-batch[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardBatchController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                   
                    
                    'card-postpaid' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-postpaid[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardPostpaidController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    
                    'card-prepaid' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-prepaid[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardPrepaidController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    
                    'voucher-campaign' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/voucher-campaign[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\VoucherCampaignController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    
                    'voucher' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/voucher[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\VoucherController::class,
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
                    
                    'card-partner-contract' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-partner-contract[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardPartnerContractController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'import-card' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/import-card[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ImportCardController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'cp-register-info' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cp-register-info[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPRegisterInfoController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'cp-request-update' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cp-request-update[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CPRequestUpdateController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'card-warehouse' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-warehouse[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardWarehouseController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                ],
                
            ],
            
            
        ],
    ],
];