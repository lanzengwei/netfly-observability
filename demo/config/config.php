<?php

declare(strict_types=1);

$env = static function (string $key, $default = null) {
    $value = getenv($key);
    return $value === false ? $default : $value;
};

return [
    'app_name' => $env('APP_NAME', 'netfly-demo'),
    'scan' => [
        'paths' => [BASE_PATH . '/app'],
    ],
];
