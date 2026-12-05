<?php

return [
    'allowed_urls' => array_values(array_filter(array_map(
        'trim',
        explode(',', env(
            'MONITOR_ALLOWED_URLS',
            'https://example.com,https://example.org'
        ))
    ))),
];
