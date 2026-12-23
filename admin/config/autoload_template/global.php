<?php

/**
 * Global Configuration Override
 *
 * You can use this file for overriding configuration values from modules, etc.
 * You would place values in here that are agnostic to the environment and not
 * sensitive to security.
 *
 * NOTE: In practice, this file will typically be INCLUDED in your source
 * control, so do not include passwords or other sensitive information in this
 * file.
 */

use Laminas\Session\Storage\SessionArrayStorage;

return [
    'db' => [
        'adapters' => [
            'Application\Db\MainAdapter' => [
                'driver' => 'Pdo',
                'dsn'    => 'mysql:dbname=ecard;host=127.0.0.1;charset=utf8',
            ],
            'Application\Db\ReportAdapter' => [
                'driver' => 'Pdo',
                'dsn'    => 'mysql:dbname=ecard;host=127.0.0.1;charset=utf8',
            ],
            'Application\Db\AirtimeAdapter' => [
                'driver' => 'Pdo',
                'dsn'    => 'mysql:dbname=ecard_airtime;host=127.0.0.1;charset=utf8',
            ],
        ],
    ],
    
    'session_config' => [
        'cookie_lifetime'     => 60*60*24*7, // Session cookie will expire in 12 hours.
        'gc_maxlifetime'      => 60*60*24*7, // How long to store session data on server (for 1 month).
    ],
    
    // Session storage configuration.
    'session_storage' => [
        'type' => SessionArrayStorage::class
    ],
    
    'img_static' => [
        'envi' => 'local',
        'url' => getenv('STATIC_BASE_URL'),
        'host' => getenv('STATIC_FTP_HOST'),
        'user' => getenv('STATIC_FTP_USER'),
        'pass' => getenv('STATIC_FTP_PASS'),
    ],
    
    'mongodb' => [
        'host' => '127.0.0.1',
        'port' => '27017',
    ],
    
    'logger' => [
        'host' => '127.0.0.1',
        'port' => '514',
        'ident' => 'ecard',
    ],
];
