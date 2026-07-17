<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;
use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\SanitizerInterface;
use Netfly\HyperfObservability\Trace\Tracer;

/**
 * @Aspect
 */
class RabbitMqAspect extends AbstractAspect
{
    public array $classes = [
        'App\\Amqp\\Consumer\\*::consume',
        'App\\Amqp\\Consumer\\*::consumeMessage',
    ];

    public function __construct(ObservabilityConfig $config, Tracer $tracer, SanitizerInterface $sanitizer)
    {
        parent::__construct($config, $tracer, $sanitizer);

        $classes = $config->get('aop.rabbitmq_classes', []);
        if (is_array($classes) && $classes !== []) {
            $this->classes = array_values(array_filter($classes, static fn ($class): bool => is_string($class) && $class !== ''));
        }
    }

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('mq', $this->operationName('mq', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
