<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Helper;

use Netfly\HyperfObservability\Logging\ObservabilityLogger;
use Netfly\HyperfObservability\Support\Container;

class LogHelper
{
    public static function info(string $message, array $context = []): void
    {
        self::log('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        Container::get()->get(ObservabilityLogger::class)->log($level, $message, $context);
    }
}
