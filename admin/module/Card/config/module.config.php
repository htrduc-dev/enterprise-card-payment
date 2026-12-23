<?php
namespace Card;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CardController::class                => Controller\Factory\CardControllerFactory::class,
            Controller\PostpaidController::class            => Controller\Factory\PostpaidControllerFactory::class,
            Controller\PostpaidBatchController::class       => Controller\Factory\PostpaidBatchControllerFactory::class,
            Controller\PrepaidController::class             => Controller\Factory\PrepaidControllerFactory::class,
            Controller\PrepaidBatchController::class        => Controller\Factory\PrepaidBatchControllerFactory::class,
            Controller\PayOfflineController::class          => Controller\Factory\PayOfflineControllerFactory::class,
            Controller\BatchController::class               => Controller\Factory\BatchControllerFactory::class,
            Controller\ImportController::class              => Controller\Factory\ImportControllerFactory::class,
            Controller\RefundController::class              => Controller\Factory\RefundControllerFactory::class,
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
            Model\CardInfoTable::class              => Model\Factory\CardInfoTableFactory::class,
            Model\CardPrefixTable::class            => Model\Factory\CardPrefixTableFactory::class,
            Model\CardBatchTable::class             => Model\Factory\CardBatchTableFactory::class,
            Model\CardBalanceLogTable::class        => Model\Factory\CardBalanceLogTableFactory::class,
            Model\CardPayOfflineTable::class        => Model\Factory\CardPayOfflineTableFactory::class,
            Model\CardPayTransTable::class          => Model\Factory\CardPayTransTableFactory::class,
            Model\CardBatchStatusTable::class       => Model\Factory\CardBatchStatusTableFactory::class,
            Model\CardStatusTable::class            => Model\Factory\CardStatusTableFactory::class,
            Model\CardRefundTransTable::class       => Model\Factory\CardRefundTransTableFactory::class,
            Model\ImportCardDetailTable::class      => Model\Factory\ImportCardDetailTableFactory::class,
            
            Service\CardManager::class => Service\Factory\CardManagerFactory::class,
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
    
    'view_helpers' => [
        'factories' => [
            View\Helper\CardView::class                 => View\Helper\Factory\CardViewFactory::class,
        ],
        'aliases' => [
            'CardView'                                  => View\Helper\CardView::class,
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
                    
                    'search-partner' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-partner',
                            'defaults' => [
                                'controller'    => Controller\CardController::class,
                                'action'        => 'searchPartner',
                            ],
                        ],
                    ],
                    
                    'search-partner-card' => [
                        'type'    => Literal::class,
                        'options' => [
                            'route'    => '/search-partner-card',
                            'defaults' => [
                                'controller'    => Controller\CardController::class,
                                'action'        => 'searchPartnerCard',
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
                    
                    'batch' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/batch[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\BatchController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'pay-offline' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/pay-offline[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PayOfflineController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'refund' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/refund[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\RefundController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'import' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/import[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ImportController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                ],
                
            ],
            
            
        ],
    ],
];