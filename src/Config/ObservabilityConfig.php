<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Config;

use Hyperf\Contract\ConfigInterface;

class ObservabilityConfig
{
    private ConfigInterface $config;

    public function __construct(ConfigInterface $config)
    {
        $this->config = $config;
    }

    public function get(string $key, $default = null)
    {
        return $this->config->get('observability.' . $key, $default);
    }

    public function enabled(string $key = 'enabled'): bool
    {
        return (bool) $this->get($key, false);
    }

    public function componentEnabled(string $component): bool
    {
        return $this->enabled('enabled') && $this->enabled('metrics.enabled') && $this->enabled('components.' . $component);
    }

    public function aopEnabled(string $component): bool
    {
        $key = $component === 'mq' ? 'rabbitmq' : $component;
        return $this->enabled('enabled') && $this->enabled('aop.enabled') && $this->enabled('aop.' . $key);
    }

    public function capture(string $key): bool
    {
        return $this->enabled('enabled') && $this->enabled('capture.enabled') && $this->enabled('capture.' . $key);
    }

    public function serviceName(): string
    {
        return (string) $this->get('service.name', 'hyperf-service');
    }

    public function env(): string
    {
        return (string) $this->get('service.env', 'dev');
    }

    public function project(): string
    {
        return (string) $this->get('service.project', 'default');
    }

    public function labels(): array
    {
        return [
            'service' => $this->serviceName(),
            'env' => $this->env(),
            'project' => $this->project(),
        ];
    }
}
