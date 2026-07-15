<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Logging;

use Monolog\Formatter\JsonFormatter as MonologJsonFormatter;

class JsonFormatter extends MonologJsonFormatter
{
    public function __construct()
    {
        parent::__construct(self::BATCH_MODE_JSON, true, true);
    }
}
