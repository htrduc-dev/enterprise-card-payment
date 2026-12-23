<?php

namespace Setting;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'controllers' => [
        'factories' => [
            Controller\CompanyConfigController::class       => Controller\Factory\CompanyConfigControllerFactory::class,
            Controller\MerchantController::class            => Controller\Factory\MerchantControllerFactory::class,
            Controller\DiscountController::class            => Controller\Factory\DiscountControllerFactory::class,
            Controller\DiscountDetailController::class      => Controller\Factory\DiscountDetailControllerFactory::class,
            Controller\ImageController::class               => Controller\Factory\ImageControllerFactory::class,
            Controller\LogSystemController::class           => Controller\Factory\LogSystemControllerFactory::class,
            Controller\BusinessUnitController::class        => Controller\Factory\BusinessUnitControllerFactory::class,
        ],
    ],


    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\SettingOptionPlugin::class => Controller\Plugin\Factory\SettingOptionPluginFactory::class,
        ],
        'aliases' => [
            'SettingOption' => Controller\Plugin\SettingOptionPlugin::class,
        ],
    ],


    'service_manager' => [
        'factories' => [
            Model\CompanyConfigTable::class             => Model\Factory\CompanyConfigTableFactory::class,
            Model\MerchantTable::class                  => Model\Factory\MerchantTableFactory::class,
            Model\DiscountTable::class                  => Model\Factory\DiscountTableFactory::class,
            Model\DiscountDetailTable::class            => Model\Factory\DiscountDetailTableFactory::class,
            Model\ImageTable::class                     => Model\Factory\ImageTableFactory::class,
            Model\AttachedFileTable::class              => Model\Factory\AttachedFileTableFactory::class,
            Model\FunctionTable::class                  => Model\Factory\FunctionTableFactory::class,

        ]
    ],

    'view_manager' => [
        'template_path_stack' => [
            'setting' => __DIR__ . '/../view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],


    'router' => [
        'routes' => [

            'setting' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/setting',
                    'defaults' => [
                        'controller' => Controller\CompanyConfigController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [

                    'company-config' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/company-config[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\CompanyConfigController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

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

                    'discount' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/discount[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\DiscountController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'discount-detail' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/discount-detail[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\DiscountDetailController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'image' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/image[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\ImageController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'log-system' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/log-system[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\LogSystemController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],
                    
                    'business-unit' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/business-unit[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\BusinessUnitController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                ],

            ],


        ],
    ],
];