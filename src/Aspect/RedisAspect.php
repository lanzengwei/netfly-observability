<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * @Aspect
 */
class RedisAspect extends AbstractAspect
{
    public array $classes = ['Hyperf\\Redis\\Redis::*'];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('redis', $this->operationName('redis', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
