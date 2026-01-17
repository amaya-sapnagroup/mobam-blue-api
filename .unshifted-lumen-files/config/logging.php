<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that gets used when writing
    | messages to the logs. The name specified in this option should match
    | one of the channels defined in the "channels" configuration array.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Out of
    | the box, Laravel uses the Monolog PHP logging library. This gives
    | you a variety of powerful log handlers / formatters to utilize.
    |
    | Available Drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog",
    |                    "custom", "stack"
    |
    */

    'channels' => [
        'stack' => [
            'driver' => 'stack',
            'channels' => ['daily'],
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/lumen.log'),
            'level' => 'debug',
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => base_path('../logs/lumen.log'), // storage_path('logs/lumen.log'),
            'level' => 'debug',
            'days' => 14,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => 'Lumen Log',
            'emoji' => ':boom:',
            'level' => 'critical',
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => 'debug',
            'handler' => SyslogUdpHandler::class,
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
            ],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'handler' => StreamHandler::class,
            'with' => [
                'stream' => 'php://stderr',
            ],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => 'debug',
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => 'debug',
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'cron_mis_freelancer' => [
            'driver' => 'daily',
            'path' => base_path('../logs/cron-mis-freelancer-excel-export.log'), // storage_path('logs/cron/mis-freelancer-excel-export.log'),
            'level' => 'info',
            'days' => 3,
        ],

        'select_sqls' => [
            'driver' => 'daily',
            'path' => base_path('../logs/mariadb-lumen-select-sql.log'), // storage_path('logs/mariadb/lumen-select-sql.log'),
            'level' => 'info',
            'days' => 3,
            'permission' => 0777,
        ],

        'update_sqls' => [
            'driver' => 'daily',
            'path' => base_path('../logs/mariadb-lumen-update-sql.log'), // storage_path('logs/mariadb/lumen-update-sql.log'),
            'level' => 'info',
            'days' => 3,
            'permission' => 0777,
        ],
        'insert_sqls' => [
            'driver' => 'daily',
            'path' => base_path('../logs/mariadb-lumen-insert-sql.log'), // storage_path('logs/mariadb/lumen-insert-sql.log'),
            'level' => 'info',
            'days' => 3,
            'permission' => 0777,
        ],
        'delete_sqls' => [
            'driver' => 'daily',
            'path' => base_path('../logs/mariadb-lumen-delete-sql.log'), // storage_path('logs/mariadb/lumen-delete-sql.log'),
            'level' => 'info',
            'days' => 3,
            'permission' => 0777,
        ],
    ],

];
