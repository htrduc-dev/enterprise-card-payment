<?php
namespace LookupInfo;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CardInfoController::class => Controller\Factory\CardInfoControllerFactory::class,
            Controller\CardTransController::class => Controller\Factory\CardTransControllerFactory::class,
            Controller\ClientCardController::class => Controller\Factory\ClientCardControllerFactory::class,
            Controller\VoucherController::class => Controller\Factory\VoucherControllerFactory::class,
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            Model\CardPayTransLookup::class => Model\Factory\CardPayTransLookupFactory::class,
            Model\ClientCardTable::class => Model\Factory\ClientCardTableFactory::class,
            Model\VoucherTransLookup::class => Model\Factory\VoucherTransLookupFactory::class,
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'lookup-info' => __DIR__ . '/../view',
        ],
    ],
    
    
    'router' => [
        'routes' => [
            
            'lookup-info' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/lookup-info',
                    'defaults' => [
                        'controller' => Controller\CardInfoController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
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
                    
                    'client-card' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/client-card[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ClientCardController::class,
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
                    
                    
                ],
                
            ],
            
            
        ],
    ],
];