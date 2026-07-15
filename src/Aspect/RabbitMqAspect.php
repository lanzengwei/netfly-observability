<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * @Aspect
 */
class RabbitMqAspect extends AbstractAspect
{
    public array $classes = ['Hyperf\\Amqp\\*::*'];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('mq', $this->operationName('mq', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
