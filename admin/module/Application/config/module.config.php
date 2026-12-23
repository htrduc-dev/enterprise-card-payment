<?php

/**
 * @see       https://github.com/laminas/laminas-mvc-skeleton for the canonical source repository
 * @copyright https://github.com/laminas/laminas-mvc-skeleton/blob/master/COPYRIGHT.md
 * @license   https://github.com/laminas/laminas-mvc-skeleton/blob/master/LICENSE.md New BSD License
 */

declare(strict_types=1);

namespace Application;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;
use Laminas\ServiceManager\Factory\InvokableFactory;

return [
    'router' => [
        'routes' => [
            'home' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/',
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action'     => 'index',
                    ],
                ],
            ],

            'application' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/application[/:action]',
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action'     => 'index',
                    ],
                ],
            ],

            'manage-file' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/manage-file[/:action]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\ManageFileController::class,
                        'action'     => 'index',
                    ],
                ],
            ],
            
            'cj-statement' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/cj-statement[/:action]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\CJStatementController::class,
                        'action'     => 'index',
                    ],
                ],
            ],

        ],
    ],

    'controllers' => [
        'factories' => [
            Controller\IndexController::class                   => Controller\Factory\IndexControllerFactory::class,
            Controller\ManageFileController::class              => Controller\Factory\ManageFileControllerFactory::class,
            Controller\CJStatementController::class             => Controller\Factory\CJStatementControllerFactory::class,
        ],
    ],

    'controller_plugins' => [
        'factories' => [
            Controller\Plugin\CommonOptionPlugin::class         => Controller\Plugin\Factory\CommonOptionPluginFactory::class,
            Controller\Plugin\StatusOptionPlugin::class         => Controller\Plugin\Factory\StatusOptionPluginFactory::class,
            Controller\Plugin\CommonFunction::class             => Controller\Plugin\Factory\CommonFunctionFactory::class,
            Controller\Plugin\CommonManageFilePlugin::class     => Controller\Plugin\Factory\CommonManageFilePluginFactory::class,
        ],
        'aliases' => [
            'CommonOption'          => Controller\Plugin\CommonOptionPlugin::class,
            'StatusOption'          => Controller\Plugin\StatusOptionPlugin::class,
            'CommonFunction'        => Controller\Plugin\CommonFunction::class,
            'CommonManageFile'      => Controller\Plugin\CommonManageFilePlugin::class,
        ],
    ],

    'service_manager' => [
        'factories' => [
            Model\ProvinceTable::class                      => Model\Factory\ProvinceTableFactory::class,
            Model\CompanyTable::class                       => Model\Factory\CompanyTableFactory::class,
            Model\DashboardStatisticModel::class            => Model\Factory\DashboardStatisticModelFactory::class,
            Model\ImportFileTable::class                    => Model\Factory\ImportFileTableFactory::class,
            Model\BusinessUnitTable::class                  => Model\Factory\BusinessUnitTableFactory::class,
            Model\CronJobLogTable::class                    => Model\Factory\CronJobLogTableFactory::class,
        ],
    ],

    'view_helpers' => [
        'factories' => [
            View\Helper\CommonView::class               => View\Helper\Factory\CommonViewFactory::class,
            View\Helper\CurrentAccount::class           => View\Helper\Factory\CurrentAccountFactory::class,
            View\Helper\ProvinceView::class             => View\Helper\Factory\ProvinceViewFactory::class,
            View\Helper\MainMenu::class                 => View\Helper\Factory\MainMenuFactory::class,
            View\Helper\Breadcrumbs::class              => View\Helper\Factory\BreadcrumbsFactory::class,
        ],
        'aliases' => [
            'CommonView'                            => View\Helper\CommonView::class,
            'CurrentAccount'                        => View\Helper\CurrentAccount::class,
            'ProvinceView'                          => View\Helper\ProvinceView::class,
            'MainMenu'                              => View\Helper\MainMenu::class,
            'Breadcrumbs'                           => View\Helper\Breadcrumbs::class,
        ],
        'invokables' => [
            //'translate' => \Zend\I18n\View\Helper\Translate::class
        ]
    ],

    'view_manager' => [
        'display_not_found_reason' => true,
        'display_exceptions'       => true,
        'doctype'                  => 'HTML5',
        'not_found_template'       => 'error/404',
        'exception_template'       => 'error/index',
        'template_map' => [
            'layout/layout'           => __DIR__ . '/../view/layout/layout.phtml',
            'application/index/index' => __DIR__ . '/../view/application/index/index.phtml',
            'error/404'               => __DIR__ . '/../view/error/404.phtml',
            'error/index'             => __DIR__ . '/../view/error/index.phtml',
        ],
        'template_path_stack' => [
            __DIR__ . '/../view',
        ],
    ],
];