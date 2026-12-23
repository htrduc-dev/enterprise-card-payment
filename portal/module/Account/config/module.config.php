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
            

            'forget-password' => [
                'type'    => Segment::class,
                'options' => [
                    'route' => '/forget-password',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'forgetPassword',
                    ],
                ],
            ],

            'recover-password' => [
                'type'    => Segment::class,
                'options' => [
                    'route' => '/recover-password',
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'recoverPassword',
                    ],
                ],
            ],



            'account' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/account',
                    'defaults' => [
                        'controller' => Controller\AccountController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
                    'change-password' => [
                        'type' => Literal::class,
                        'options' => [
                            'route'    => '/change-password',
                            'defaults' => [
                                'controller' => Controller\AccountController::class,
                                'action'     => 'changePassword',
                            ],
                        ],
                    ],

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

                    'api-pay' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/api-pay',
                            'defaults' => [
                                'controller'    => Controller\CardPartnerController::class,
                                'action'        => 'apiPay',
                            ],
                        ],
                    ],
                    
                    'card-partner-payment' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/card-partner-payment[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CardPartnerPaymentController::class,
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
            Controller\AuthController::class                    => Controller\Factory\AuthControllerFactory::class,
            Controller\CardPartnerController::class             => Controller\Factory\CardPartnerControllerFactory::class,
            Controller\CardPartnerPaymentController::class      => Controller\Factory\CardPartnerPaymentControllerFactory::class,
            Controller\AccountController::class                 => Controller\Factory\AccountControllerFactory::class,

        ],
    ],
    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\CurrentAccountPlugin::class => Controller\Plugin\Factory\CurrentAccountPluginFactory::class,
        ],
        'aliases' => [
            'CurrentAccount' => Controller\Plugin\CurrentAccountPlugin::class,
        ],
    ],
    'service_manager' => [
        'factories' => [
            Model\CardPartnerTable::class               => Model\Factory\CardPartnerTableFactory::class,
            Model\CardPartnerPaymentTable::class        => Model\Factory\CardPartnerPaymentTableFactory::class,
            Model\FunctionsTable::class                 => Model\Factory\FunctionsTableFactory::class,
            Service\AuthManager::class                  => Service\Factory\AuthManagerFactory::class,
            \Laminas\Authentication\AuthenticationService::class => Service\Factory\AuthenticationServiceFactory::class,
            Service\AuthAdapter::class                  => Service\Factory\AuthAdapterFactory::class,
        ]
    ],
    'view_manager' => [
        'template_path_stack' => [
            'account' => __DIR__ . '/../view',
        ],
    ],

];
