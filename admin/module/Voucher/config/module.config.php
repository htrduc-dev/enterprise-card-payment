<?php

namespace Voucher;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [

    'router' => [
        'routes' => [

            'voucher' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/voucher',
                    'defaults' => [
                        'controller' => Controller\VoucherController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [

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

                    'voucher-pdf' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/voucher-pdf[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\VoucherPdfController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'campaign' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/campaign[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CampaignController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                ],

            ],


        ],
    ],
    
    'controllers' => [
        'factories' => [
            Controller\VoucherController::class => Controller\Factory\VoucherControllerFactory::class,
            Controller\VoucherPdfController::class => Controller\Factory\VoucherPdfControllerFactory::class,
            Controller\CampaignController::class => Controller\Factory\CampaignControllerFactory::class,
        ],
    ],
    
    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\VoucherOptionPlugin::class => Controller\Plugin\Factory\VoucherOptionPluginFactory::class,
        ],
        'aliases' => [
            'VoucherOption' => Controller\Plugin\VoucherOptionPlugin::class,
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            Model\VoucherTable::class => Model\Factory\VoucherTableFactory::class,
            Model\VoucherCampaignTable::class => Model\Factory\VoucherCampaignTableFactory::class,
            Model\VoucherCampaignStatusTable::class => Model\Factory\VoucherCampaignStatusTableFactory::class,
            Model\VoucherTransTable::class => Model\Factory\VoucherTransTableFactory::class,
            Model\VoucherBankTable::class => Model\Factory\VoucherBankTableFactory::class,
            
            
            Service\VoucherManager::class => Service\Factory\VoucherManagerFactory::class,
        ]
    ],
    
    
    
    'view_manager' => [
        'template_path_stack' => [
            'voucher' => __DIR__ . '/../view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],
];