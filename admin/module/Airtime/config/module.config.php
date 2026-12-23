<?php
namespace Airtime;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'router' => [
        'routes' => [
            
            'airtime' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/airtime',
                    'defaults' => [
                        'controller' => Controller\MerchantController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
                    'merchant' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/merchant[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\MerchantController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'trans' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/trans[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\TransController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                ]
                
            ],
            
            
        ],
    ],
    
    
    'controllers' => [
        'factories' => [
            Controller\MerchantController::class            => Controller\Factory\MerchantControllerFactory::class,
            Controller\TransController::class               => Controller\Factory\TransControllerFactory::class,
            //Controller\PersonalController::class            => Controller\Factory\PersonalControllerFactory::class,
            
        ],
    ],
    
    
    /*
    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\CardPartnerOptionPlugin::class => Controller\Plugin\Factory\CardPartnerOptionPluginFactory::class,
        ],
        'aliases' => [
            'CardPartnerOption' => Controller\Plugin\CardPartnerOptionPlugin::class,
        ],
    ],
    */
    
    'service_manager' => [
        'factories' => [
            Model\AirtimeMerchantTable::class               => Model\Factory\AirtimeMerchantTableFactory::class,
            Model\AirtimeTopupTable::class                  => Model\Factory\AirtimeTopupTableFactory::class,
            Model\AirtimeTransTable::class                  => Model\Factory\AirtimeTransTableFactory::class,
            //Model\CardPartnerContractTable::class       => Model\Factory\CardPartnerContractTableFactory::class,
            //Model\CardPartnerStatementTable::class      => Model\Factory\CardPartnerStatementTableFactory::class,
            //Model\ContractStatusTable::class            => Model\Factory\ContractStatusTableFactory::class,
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'airtime' => __DIR__ . '/../view',
        ],
    ],
    
];