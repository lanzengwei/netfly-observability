<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;

/**
 * @Aspect
 */
class MySqlAspect extends AbstractAspect
{
    public array $classes = ['Hyperf\\Database\\Connection::*'];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        return $this->trace('mysql', $this->operationName('mysql', $proceedingJoinPoint), $proceedingJoinPoint);
    }
}
