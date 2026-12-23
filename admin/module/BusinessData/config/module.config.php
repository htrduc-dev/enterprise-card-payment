<?php
namespace BusinessData;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CardTransController::class => Controller\Factory\CardTransControllerFactory::class,
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            Model\CardPayTransBusDat::class => Model\Factory\CardPayTransBusDatFactory::class,
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'business-data' => __DIR__ . '/../view',
        ],
    ],
    
    
    'router' => [
        'routes' => [
            
            
            
            'business-data' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/business-data',
                    'defaults' => [
                        'controller' => Controller\CardTransController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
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
                    
                    
                    
                    
                    
                ],
                
            ],
            
            
        ],
    ],
];