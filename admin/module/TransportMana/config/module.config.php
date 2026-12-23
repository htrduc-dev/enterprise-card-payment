<?php
namespace TransportMana;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;
use Laminas\ServiceManager\Factory\InvokableFactory;

return [
    'controllers' => [
        'factories' => [
            Controller\DriverController::class => Controller\Factory\DriverControllerFactory::class,
            Controller\TaxiController::class => Controller\Factory\TaxiControllerFactory::class,
            Controller\DeviceController::class => InvokableFactory::class,
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            Model\DriverTable::class => Model\Factory\DriverTableFactory::class,
            Model\TaxiTable::class => Model\Factory\TaxiTableFactory::class,
            
            Service\DriverManager::class => Service\Factory\DriverManagerFactory::class,
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'transport-mana' => __DIR__ . '/../view',
        ],
    ],
    
    
    'router' => [
        'routes' => [
            
            
            
            'transport-mana' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/transport-mana',
                    'defaults' => [
                        'controller' => Controller\DriverController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
                    'driver' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/driver[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\DriverController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'taxi' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/taxi[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\TaxiController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'device' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/device[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\DeviceController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                ],
                
            ],
            
            
        ],
    ],
];