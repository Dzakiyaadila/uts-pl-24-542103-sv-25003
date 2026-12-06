 <?php

return [

    'namespace' => 'endpointwatch',

    'storage' => [

        'host' => env('REDIS_HOST', '127.0.0.1'),

        'port' => (int) env('REDIS_PORT', 6379),

        'password' => env('REDIS_PASSWORD'),

        'database' => (int) env('METRICS_REDIS_DB', 2),

        'timeout' => 1.0,

        'read_write_timeout' => 1.0,

    ],

];