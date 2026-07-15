<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * @Aspect
 */
class HttpAspect extends AbstractAspect
{
    public array $classes = ['App\\Controller\\*Controller::*'];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('http', $this->operationName('http', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
