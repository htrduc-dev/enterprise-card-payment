<?php

namespace Base;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'router' => [
        'routes' => [

            'base' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/base',
                    'defaults' => [
                        'controller' => Controller\PartnerDepartmentController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [

                    'partner-department' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/partner-department[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PartnerDepartmentController::class,
                                'action'        => 'index',
                            ],
                        ],
                    ],

                    'partner-staff' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/partner-staff[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\PartnerStaffController::class,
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

                    'statement' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/statement[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\StatementController::class,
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
                                'controller'    => Controller\ImportPartnerStaffController::class,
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
            Controller\PartnerDepartmentController::class   => Controller\Factory\PartnerDepartmentControllerFactory::class,
            Controller\PartnerStaffController::class        => Controller\Factory\PartnerStaffControllerFactory::class,
            Controller\ClientCardController::class          => Controller\Factory\ClientCardControllerFactory::class,
            Controller\StatementController::class           => Controller\Factory\StatementControllerFactory::class,
            Controller\ImportPartnerStaffController::class  => Controller\Factory\ImportPartnerStaffControllerFactory::class,
        ],
    ],

    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\PartnerDepartmentOptionPlugin::class  => Controller\Plugin\Factory\PartnerDepartmentOptionPluginFactory::class,
            Controller\Plugin\PartnerStaffOptionPlugin::class       => Controller\Plugin\Factory\PartnerStaffOptionPluginFactory::class,
            Controller\Plugin\SettingOptionPlugin::class            => Controller\Plugin\Factory\SettingOptionPluginFactory::class,
        ],
        'aliases' => [
            'PartnerDepartmentOption'   => Controller\Plugin\PartnerDepartmentOptionPlugin::class,
            'PartnerStaffOption'        => Controller\Plugin\PartnerStaffOptionPlugin::class,
            'SettingOption'             => Controller\Plugin\SettingOptionPlugin::class,
        ],
    ],

    'service_manager' => [
        'factories' => [
            Model\PartnerDepartmentTable::class         => Model\Factory\PartnerDepartmentTableFactory::class,
            Model\PartnerStaffTable::class              => Model\Factory\PartnerStaffTableFactory::class,
            Model\ClientCardTable::class                => Model\Factory\ClientCardTableFactory::class,
            Model\CardPartnerStatementTable::class      => Model\Factory\CardPartnerStatementTableFactory::class,
            Model\StatementDateTable::class             => Model\Factory\StatementDateTableFactory::class,
            Model\CardPartnerFileTable::class           => Model\Factory\CardPartnerFileTableFactory::class,
            Model\CardPartnerContractTable::class       => Model\Factory\CardPartnerContractTableFactory::class,
            Model\DiscountTable::class                  => Model\Factory\DiscountTableFactory::class,
            Model\DiscountPrepaidTable::class           => Model\Factory\DiscountPrepaidTableFactory::class,
            Model\DiscountPrepaidClientTable::class     => Model\Factory\DiscountPrepaidClientTableFactory::class,
        ]
    ],

    'view_manager' => [
        'template_path_stack' => [
            'base' => __DIR__ . '/../view',
        ],
    ],

];
