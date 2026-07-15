<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Logging;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Psr\Log\LoggerInterface;

class ObservabilityLogger
{
    private ObservabilityConfig $config;
    private TraceProcessor $processor;
    private ?LoggerInterface $logger = null;

    public function __construct(ObservabilityConfig $config, TraceProcessor $processor)
    {
        $this->config = $config;
        $this->processor = $processor;
    }

    public function logger(): LoggerInterface
    {
        if ($this->logger) return $this->logger;
        $path = (string) $this->config->get('logging.path');
        $dir = dirname($path);
        if (! is_dir($dir)) @mkdir($dir, 0777, true);
        $logger = new Logger('observability');
        $handler = new StreamHandler($path, Logger::toMonologLevel((string) $this->config->get('logging.level', 'info')));
        $handler->setFormatter(new JsonFormatter());
        $logger->pushHandler($handler);
        $logger->pushProcessor($this->processor);
        return $this->logger = $logger;
    }

    public function log(string $level, string $message, array $context = []): void
    {
        if ($this->config->enabled('enabled') && $this->config->enabled('logging.enabled')) {
            $this->logger()->log($level, $message, $context);
        }
    }
}
