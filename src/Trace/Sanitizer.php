<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Trace;

use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\SanitizerInterface;

class Sanitizer implements SanitizerInterface
{
    private ObservabilityConfig $config;

    public function __construct(ObservabilityConfig $config)
    {
        $this->config = $config;
    }

    public function sanitize($value)
    {
        $value = $this->walk($value);
        $encoded = is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $max = (int) $this->config->get('capture.max_payload_bytes', 4096);
        if ($max > 0 && strlen($encoded) > $max) {
            return substr($encoded, 0, $max) . '...truncated';
        }
        return $value;
    }

    private function walk($value)
    {
        if (! is_array($value)) {
            return $value;
        }
        $fields = array_map('strtolower', (array) $this->config->get('sanitize.fields', []));
        $replacement = (string) $this->config->get('sanitize.replacement', '***');
        foreach ($value as $key => $item) {
            if ($this->config->enabled('sanitize.enabled') && in_array(strtolower((string) $key), $fields, true)) {
                $value[$key] = $replacement;
                continue;
            }
            $value[$key] = $this->walk($item);
        }
        return $value;
    }
}
