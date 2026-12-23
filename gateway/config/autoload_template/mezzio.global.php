<?php

declare(strict_types=1);

use Laminas\ConfigAggregator\ConfigAggregator;

return [
    // Toggle the configuration cache. Set this to boolean false, or remove the
    // directive, to disable configuration caching. Toggling development mode
    // will also disable it by default; clear the configuration cache using
    // `composer clear-config-cache`.
    ConfigAggregator::ENABLE_CACHE => true,

    // Enable debugging; typically used to provide debugging information within templates.
    'debug'  => false,
    'mezzio' => [
        // Provide templates for the error handling middleware to use when
        // generating responses.
        'error_handler' => [
            'template_404'   => 'error::404',
            'template_error' => 'error::error',
        ],
    ],
    
    'db' => [
        'adapters' => [
            'Application\Db\MainAdapter' => [
                'driver'    => 'Pdo',
                'dsn'       => 'mysql:dbname=ecard;host=127.0.0.1;charset=utf8',
                'username'  => 'root',
                'password'  => '',
            ],
            'Application\Db\PaymentAdapter' => [
                'driver'    => 'Pdo',
                'dsn'       => 'mysql:dbname=' . getenv('PAYMENT_DB_NAME') . ';host=' . getenv('PAYMENT_DB_HOST') . ';charset=utf8',
                'username'  => getenv('PAYMENT_DB_USER'),
                'password'  => getenv('PAYMENT_DB_PASS'),
            ],
        ],
    ],
    
    'mongodb' => [
        'host' => '127.0.0.1',
        'port' => '27017',
    ],
    
    'img_static' => [
        'envi' => 'local',
        'url' => getenv('STATIC_BASE_URL'),
        'host' => getenv('STATIC_FTP_HOST'),
        'user' => getenv('STATIC_FTP_USER'),
        'pass' => getenv('STATIC_FTP_PASS'),
    ],
    
    'syslog' => [
        'channel'   => 'ECard',
        'host'      => getenv('SYSLOG_HOST'),
        'port'      => '514',
        'debug'     => true,
    ],
    
    'config_common' => [
        'envi'                  => 'LOCAL', // LOCAL, DEV, STA, PRO
        'qr_generator_key'      => getenv('QR_GENERATOR_KEY'),
    ],
];
