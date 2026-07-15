<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * @Aspect
 */
class GrpcAspect extends AbstractAspect
{
    public array $classes = ['App\\Grpc\\*::*'];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('grpc', $this->operationName('grpc', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
