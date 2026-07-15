<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * @Aspect
 */
class AsyncAspect extends AbstractAspect
{
    public array $classes = ['Hyperf\\AsyncQueue\\*::*'];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('async', $this->operationName('async', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
