<?php

namespace Card;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CardController::class                => Controller\Factory\CardControllerFactory::class,
            Controller\PostpaidController::class            => Controller\Factory\PostpaidControllerFactory::class,
            Controller\PrepaidController::class             => Controller\Factory\PrepaidControllerFactory::class,
            Controller\GiveAwayController::class            => Controller\Factory\GiveAwayControllerFactory::class,
            Controller\RequestTopupController::class        => Controller\Factory\RequestTopupControllerFactory::class,
        ],
    ],

    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\CardOptionPlugin::class => Controller\Plugin\Factory\CardOptionPluginFactory::class,
        ],
        'aliases' => [
            'CardOption' => Controller\Plugin\CardOptionPlugin::class,
        ],
    ],

    'service_manager' => [
        'factories' => [
            Model\CardInfoTable::class          => Model\Factory\CardInfoTableFactory::class,
            Model\CompanyConfigTable::class     => Model\Factory\CompanyConfigTableFactory::class,
            Model\CardBatchTable::class         => Model\Factory\CardBatchTableFactory::class,
            Model\CardPayTransTable::class      => Model\Factory\CardPayTransTableFactory::class,
            Service\CardManager::class          => Service\Factory\CardManagerFactory::class,
            Model\CardPrefixTable::class        => Model\Factory\CardPrefixTableFactory::class,
            Model\CardBalanceLogTable::class    => Model\Factory\CardBalanceLogTableFactory::class,
            Model\CardGiveAwayTable::class      => Model\Factory\CardGiveAwayTableFactory::class,
            Model\RequestTopupTable::class      => Model\Factory\RequestTopupTableFactory::class,
        ]
    ],

    'view_manager' => [
        'template_path_stack' => [
            'card' => __DIR__ . '/../view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],


    'router' => [
        'routes' => [
            'card' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/card',
                    'defaults' => [
                        'controller' => Controller\CardController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                   
                    'postpaid' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/postpaid[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PostpaidController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                  
                    'prepaid' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/prepaid[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PrepaidController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                 
                    'send-mail' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/send-mail',
                            'defaults' => [
                                'controller'    => Controller\CardController::class,
                                'action'        => 'sendMail',
                            ],
                        ],
                    ],

                    'give-away' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/give-away[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\GiveAwayController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'search-give-away' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-give-away',
                            'defaults' => [
                                'controller'    => Controller\CardController::class,
                                'action'        => 'searchGiveAway',
                            ],
                        ],
                    ],

                    'search-topup' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-topup',
                            'defaults' => [
                                'controller'    => Controller\CardController::class,
                                'action'        => 'searchTopup',
                            ],
                        ],
                    ],

                    'get-info-card' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/get-info-card',
                            'defaults' => [
                                'controller'    => Controller\CardController::class,
                                'action'        => 'getInfoCard',
                            ],
                        ],
                    ],

                    'request-topup' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/request-topup[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\RequestTopupController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                ],
            ],
        ],
    ],
];
