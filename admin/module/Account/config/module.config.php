<?php

namespace Account;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'router' => [
        'routes' => [
            
            'login' => [
                'type' => Literal::class,
                'options' => [
                    'route'    => '/login',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'login',
                    ],
                ],
            ],
            
            'logout' => [
                'type' => Literal::class,
                'options' => [
                    'route'    => '/logout',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'logout',
                    ],
                ],
            ],
            
            'not-authorized' => [
                'type' => Literal::class,
                'options' => [
                    'route'    => '/not-authorized',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'notAuthorized',
                    ],
                ],
            ],
            
            'not-found' => [
                'type' => Literal::class,
                'options' => [
                    'route'    => '/not-found',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'notFound',
                    ],
                ],
            ],
            
            'change-password' => [
                'type' => Literal::class,
                'options' => [
                    'route'    => '/change-password',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'changePassword',
                    ],
                ],
            ],
            
            'account' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/account',
                    'defaults' => [
                        'controller' => Controller\AgencyController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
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
                    
                    'role' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/role[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\RoleController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'permission' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/permission[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PermissionController::class,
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
                    
                ],
                
            ],
            
            
        ],
    ],
    
    'controllers' => [
        'factories' => [
            Controller\AuthController::class            => Controller\Factory\AuthControllerFactory::class,
            Controller\AgencyController::class          => Controller\Factory\AgencyControllerFactory::class,
            Controller\RoleController::class            => Controller\Factory\RoleControllerFactory::class,
            Controller\PermissionController::class      => Controller\Factory\PermissionControllerFactory::class,
            Controller\FilterDataController::class      => Controller\Factory\FilterDataControllerFactory::class,
        ],
    ],
    
    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\CurrentAccountPlugin::class => Controller\Plugin\Factory\CurrentAccountPluginFactory::class,
            Controller\Plugin\AccountOptionPlugin::class => Controller\Plugin\Factory\AccountOptionPluginFactory::class,
        ],
        'aliases' => [
            'CurrentAccount' => Controller\Plugin\CurrentAccountPlugin::class,
            'AccountOption' => Controller\Plugin\AccountOptionPlugin::class,
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            Model\AgencyTable::class => Model\Factory\AgencyTableFactory::class,
            Model\FunctionsTable::class => Model\Factory\FunctionsTableFactory::class,
            Model\RoleTable::class => Model\Factory\RoleTableFactory::class,
            Model\RoleFunctionTable::class => Model\Factory\RoleFunctionTableFactory::class,
            
            \Laminas\Authentication\AuthenticationService::class => Service\Factory\AuthenticationServiceFactory::class,
            Service\AuthManager::class => Service\Factory\AuthManagerFactory::class,
            Service\AuthAdapter::class => Service\Factory\AuthAdapterFactory::class,
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'account' => __DIR__ . '/../view',
        ],
    ],
    
];