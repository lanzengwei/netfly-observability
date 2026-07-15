<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Contract;

interface SpanExporterInterface
{
    public function export(array $spans): void;
}
