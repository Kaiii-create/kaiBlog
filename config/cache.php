<?php

return [
    'default' => env('cache.driver', 'file'),

    'stores' => [
        'file' => [
            'type' => 'File',
            'path' => '',
            'prefix' => '',
            'expire' => 0,
            'tag_prefix' => 'tag:',
            'serialize' => [],
        ],
        'redis' => [
            'type' => 'redis',
            'host' => env('cache.host', '127.0.0.1'),
            'port' => env('cache.port', 6379),
            'password' => env('cache.password', ''),
            'select' => env('cache.select', 0),
            'timeout' => env('cache.timeout', 0),
            'expire' => 0,
            'persistent' => false,
            'prefix' => 'kaiii:',
            'tag_prefix' => 'tag:',
            'serialize' => [],
        ],
    ],
];
