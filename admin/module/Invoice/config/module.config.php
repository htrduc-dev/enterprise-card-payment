<?php
namespace Invoice;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    
    'router' => [
        'routes' => [
            
            'invoice' => [
                'type'    => Literal::class,
                'options' => [
                    'route' => '/invoice',
                    'defaults' => [
                        'controller' => Controller\InvoiceController::class,
                        'action'     => 'index',
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    
                    'contract' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/contract[/:action]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                'controller'    => Controller\InvoiceContractController::class,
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
            Controller\InvoiceController::class             => Controller\Factory\InvoiceControllerFactory::class,
            Controller\InvoiceContractController::class     => Controller\Factory\InvoiceContractControllerFactory::class,
        ],
    ],
    
    /*
     'controller_plugins' => [
     'factories' => [
     Controller\Plugin\VoucherOptionPlugin::class => Controller\Plugin\Factory\VoucherOptionPluginFactory::class,
     ],
     'aliases' => [
     'VoucherOption' => Controller\Plugin\VoucherOptionPlugin::class,
     ],
     ],
     */
    
    'service_manager' => [
        'factories' => [
            Model\InvoiceTable::class => Model\Factory\InvoiceTableFactory::class,
            
        ]
    ],
    
    'view_manager' => [
        'template_path_stack' => [
            'invoice' => __DIR__ . '/../view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],
];