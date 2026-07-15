<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Contract;

interface SanitizerInterface
{
    public function sanitize($value);
}
